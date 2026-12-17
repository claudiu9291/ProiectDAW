<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ProductRepositoryInterface;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UploadRejectedException;
use App\Exceptions\ValidationException;
use App\Models\AbstractProduct;
use App\Models\BioProduct;
use App\Models\ProductFactory;
use App\Models\User;
use App\Repositories\PdoLookupRepository;
use App\Security\ImageUpload;
use InvalidArgumentException;
use PDOException;

/**
 * Scenarii de utilizare: vizualizare catalog, detalii produs, adăugare, editare și ștergere produs.
 */
final class ProductController extends Controller
{
    private const PER_PAGE = 12;

    private function products(): ProductRepositoryInterface
    {
        return $this->container->get(ProductRepositoryInterface::class);
    }

    private function lookup(): PdoLookupRepository
    {
        return $this->container->get(PdoLookupRepository::class);
    }

    public function index(Request $request): Response
    {
        $query = mb_substr($request->string('q'), 0, 80);
        $categorySlug = $request->string('categorie');
        $category = $categorySlug !== '' ? $this->lookup()->categoryBySlug($categorySlug) : null;
        $categoryId = $category['id'] ?? null;
        $page = max(1, $request->int('pagina', 1));

        $total = $this->products()->countSearch($query, $categoryId);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $items = $this->products()->search($query, $categoryId, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        if ($query !== '') {
            $this->log('PRODUCT_SEARCH', ['q' => $query, 'results' => $total], 'DEBUG');
        }

        $title = $category !== null ? $category['name'] . ' de la fermieri locali' : 'Catalog produse bio și tradiționale';

        return $this->render('products/index', [
            'title' => $title,
            'description' => 'Catalogul AgroLocal: ' . ($category['name'] ?? 'miere, legume, fructe, lactate și ouă')
                . ' de la fermieri români verificați. Prețuri transparente și reducere de 5% pentru produsele bio.',
            'products' => $items,
            'categories' => $this->lookup()->categories(),
            'activeCategory' => $category,
            'query' => $query,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            // Rezultatele căutărilor nu se indexează; paginile de categorie au propriul URL canonic.
            'noindex' => $query !== '',
            'canonical' => $this->absoluteUrl('produse') . ($category !== null ? '?categorie=' . rawurlencode($category['slug']) : ''),
            'jsonLd' => [[
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => $title,
                'itemListElement' => array_map(fn (AbstractProduct $p, int $i): array => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => $this->absoluteUrl('produs/' . $p->getSlug()),
                    'name' => $p->getName(),
                ], $items, array_keys($items)),
            ]],
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $product = $this->products()->findBySlug($slug);
        if ($product === null) {
            throw new NotFoundException('Produsul căutat nu există sau a fost retras din vânzare.');
        }

        $user = $this->user();

        return $this->render('products/show', [
            'title' => $product->getName() . ' – ' . ($product->getFarmName() ?? 'fermier local'),
            'description' => mb_substr(
                $product->getName() . ' de la ' . ($product->getFarmName() ?? 'un fermier local') . ', ' . ($product->getLocality() ?? 'România')
                . '. ' . ($product->getDescription() ?: 'Produs proaspăt, direct de la producător.'),
                0,
                158
            ),
            'product' => $product,
            'canManage' => $user !== null && $user->canManageProduct($product),
            'related' => array_values(array_filter(
                $this->products()->search(null, $product->getCategoryId(), 4),
                static fn (AbstractProduct $p): bool => $p->getId() !== $product->getId()
            )),
            'ogImage' => $product->getImagePath(),
            'jsonLd' => [$this->productSchema($product), [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => $this->absoluteUrl('')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produse', 'item' => $this->absoluteUrl('produse')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $product->getName(), 'item' => $this->absoluteUrl('produs/' . $product->getSlug())],
                ],
            ]],
        ]);
    }

    public function mine(Request $request): Response
    {
        $user = $this->auth->requireUser();
        $products = $this->products()->findByFarmer($user->isAdmin() ? null : $user->id);

        return $this->render('products/mine', [
            'title' => $user->isAdmin() ? 'Toate produsele' : 'Produsele mele',
            'noindex' => true,
            'products' => $products,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->assertCanSell();
        return $this->renderForm(null);
    }

    public function store(Request $request): Response
    {
        $user = $this->assertCanSell();
        $image = null;

        try {
            $product = $this->buildProduct($request);
            $product->setFarmer($user->id);
            $product->setSlug($this->uniqueSlug($product->getName()));
            $image = $this->storeImage($request);
            if ($image !== null) {
                $product->setImageFilename($image);
            }

            $this->products()->save($product);
        } catch (UploadRejectedException $e) {
            $this->log('UPLOAD_REJECTED', ['reason' => $e->getMessage(), 'file' => $request->file('image')['name'] ?? null], 'WARNING');
            return $this->backWithInput($request, '/produse/adauga', $e->getMessage());
        } catch (InvalidArgumentException | ValidationException $e) {
            $this->deleteImage($image);
            return $this->backWithInput($request, '/produse/adauga', $this->errorMessage($e));
        } catch (PDOException $e) {
            $this->deleteImage($image);
            $this->log('PRODUCT_SAVE_FAILED', ['error' => $e->getMessage()], 'ERROR');
            return $this->backWithInput($request, '/produse/adauga', 'Produsul nu a putut fi salvat. Verifică datele și încearcă din nou.');
        }

        $this->log('PRODUCT_CREATED', ['id' => $product->getId(), 'name' => $product->getName(), 'type' => $product->getType()]);
        $this->flash('success', "Produsul „{$product->getName()}” a fost publicat.");
        return $this->redirect('/produs/' . $product->getSlug());
    }

    public function edit(Request $request, string $id): Response
    {
        $product = $this->findManageable((int) $id);
        return $this->renderForm($product);
    }

    public function update(Request $request, string $id): Response
    {
        $existing = $this->findManageable((int) $id);
        $image = null;

        try {
            $product = $this->buildProduct($request);
            $product->setId((int) $existing->getId());
            $product->setFarmer((int) $existing->getFarmerId());
            $product->setSlug($existing->getSlug());
            $product->setImageFilename($existing->getImageFilename());
            $image = $this->storeImage($request);
            if ($image !== null) {
                $product->setImageFilename($image);
            }

            $this->products()->save($product);
        } catch (UploadRejectedException $e) {
            $this->log('UPLOAD_REJECTED', ['reason' => $e->getMessage(), 'file' => $request->file('image')['name'] ?? null], 'WARNING');
            return $this->backWithInput($request, '/produse/' . $existing->getId() . '/editare', $e->getMessage());
        } catch (InvalidArgumentException | ValidationException $e) {
            $this->deleteImage($image);
            return $this->backWithInput($request, '/produse/' . $existing->getId() . '/editare', $this->errorMessage($e));
        }
        if ($image !== null && $existing->isUploadedImage()) {
            $this->deleteImage($existing->getImageFilename());
        }

        $this->log('PRODUCT_UPDATED', ['id' => $product->getId(), 'name' => $product->getName()]);
        $this->flash('success', "Produsul „{$product->getName()}” a fost actualizat.");
        return $this->redirect('/produs/' . $product->getSlug());
    }

    public function destroy(Request $request, string $id): Response
    {
        $product = $this->findManageable((int) $id);
        $deleted = $this->products()->delete((int) $product->getId());
        if ($deleted && $product->isUploadedImage()) {
            $this->deleteImage($product->getImageFilename());
        }
        $this->log('PRODUCT_DELETED', ['id' => $product->getId(), 'name' => $product->getName(), 'mode' => $deleted ? 'sters' : 'arhivat']);

        $this->flash('success', $deleted
            ? "Produsul „{$product->getName()}” a fost șters."
            : "Produsul „{$product->getName()}” apare în comenzi, așa că a fost arhivat (nu mai este vizibil în catalog).");
        return $this->redirect('/fermier/produse');
    }

    private function buildProduct(Request $request): AbstractProduct
    {
        $categoryId = $request->int('category_id');
        if (!$this->lookup()->categoryExists($categoryId)) {
            throw new InvalidArgumentException('Alege o categorie validă.');
        }
        $price = str_replace(',', '.', $request->string('base_price'));
        if (!is_numeric($price)) {
            throw new InvalidArgumentException('Prețul trebuie să fie un număr.');
        }
        $stock = $request->string('stock');
        if (!ctype_digit($stock)) {
            throw new InvalidArgumentException('Stocul trebuie să fie un număr întreg pozitiv.');
        }

        $product = ProductFactory::create(
            $request->string('name'),
            (float) $price,
            (int) $stock,
            $request->string('eco_certificate')
        );
        $product->setDescription($request->string('description'));
        $product->setUnit($request->string('unit', 'buc'));
        $product->setCategory($categoryId);
        return $product;
    }

    private function renderForm(?AbstractProduct $product): Response
    {
        return $this->render('products/form', [
            'title' => $product === null ? 'Adaugă un produs nou' : 'Editează: ' . $product->getName(),
            'noindex' => true,
            'product' => $product,
            'categories' => $this->lookup()->categories(),
            'units' => AbstractProduct::UNITS,
            'ecoCertificate' => $product instanceof BioProduct ? $product->getCertificatEco() : '',
            'maxUploadBytes' => ImageUpload::MAX_BYTES,
            'allowedExtensions' => array_keys(ImageUpload::EXTENSIONS),
        ]);
    }

    private function findManageable(int $id): AbstractProduct
    {
        $product = $this->products()->findById($id);
        if ($product === null) {
            throw new NotFoundException('Produsul nu există.');
        }
        $user = $this->auth->requireUser();
        if (!$user->canManageProduct($product)) {
            throw new AuthorizationException('Poți modifica doar produsele propriei ferme.');
        }
        return $product;
    }

    private function assertCanSell(): User
    {
        $user = $this->auth->requirePermission('product.create');
        if ($user->isFarmer() && !$this->container->get(\App\Contracts\UserRepositoryInterface::class)->hasFarmerProfile($user->id)) {
            throw new AuthorizationException('Contul tău de fermier nu are încă un profil de fermă.');
        }
        if ($user->isAdmin() && !$this->container->get(\App\Contracts\UserRepositoryInterface::class)->hasFarmerProfile($user->id)) {
            throw new AuthorizationException('Administratorul poate edita produsele fermierilor, dar nu are o fermă proprie pentru a publica produse.');
        }
        return $user;
    }

    private function uniqueSlug(string $name): string
    {
        $base = AbstractProduct::slugify($name);
        $slug = $base;
        for ($i = 2; $this->products()->slugExists($slug); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    /** Date structurate schema.org/Product (preț, stoc, producător) pentru rezultatele Google. */
    private function productSchema(AbstractProduct $product): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->getName(),
            'image' => $this->absoluteUrl($product->getImagePath()),
            'description' => $product->getDescription() ?: $product->getName(),
            'sku' => 'AGRO-' . $product->getId(),
            'category' => $product->getCategoryName(),
            'brand' => ['@type' => 'Brand', 'name' => $product->getFarmName() ?? 'AgroLocal'],
            'offers' => [
                '@type' => 'Offer',
                'url' => $this->absoluteUrl('produs/' . $product->getSlug()),
                'price' => number_format($product->calculateFinalPrice(), 2, '.', ''),
                'priceCurrency' => 'RON',
                'availability' => $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ];
    }

    /** Salvează fotografia trimisă (dacă există) și întoarce numele fișierului curățat. */
    private function storeImage(Request $request): ?string
    {
        $file = $request->file('image');
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $this->container->get(ImageUpload::class)->store($file, $this->uploadsDirectory());
    }

    private function uploadsDirectory(): string
    {
        return (string) $this->container->get('paths.uploads');
    }

    /** Șterge doar fișiere încărcate de noi (nume aleator .jpg), niciodată imaginile demo. */
    private function deleteImage(?string $filename): void
    {
        if ($filename !== null && preg_match('/^[a-f0-9]{32}\.jpg$/', $filename)) {
            @unlink($this->uploadsDirectory() . '/' . $filename);
        }
    }

    private function errorMessage(\Throwable $e): string
    {
        if ($e instanceof ValidationException && $e->getErrors() !== []) {
            return implode(' ', $e->getErrors());
        }
        return $e->getMessage();
    }
}
