<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ProductRepositoryInterface;
use App\Models\AbstractProduct;
use App\Models\BioProduct;
use App\Models\ProductFactory;
use PDO;

/**
 * Implementarea Repository pentru produse, cu PDO și prepared statements (fără concatenare de input în SQL).
 */
final class PdoProductRepository implements ProductRepositoryInterface
{
    private const SELECT = <<<SQL
        SELECT p.id, p.farmer_id, p.category_id, p.name, p.slug, p.description, p.base_price, p.stock,
               p.unit, p.image_filename, p.is_active, p.created_at,
               c.name AS category_name, c.slug AS category_slug, f.farm_name, e.code AS eco_code,
               l.name AS locality, co.name AS county
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        INNER JOIN farmers f ON f.user_id = p.farmer_id
        LEFT JOIN eco_certificates e ON e.id = p.eco_certificate_id
        LEFT JOIN localities l ON l.id = f.locality_id
        LEFT JOIN counties co ON co.id = l.county_id
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function search(?string $query = null, ?int $categoryId = null, int $limit = 48, int $offset = 0): array
    {
        [$where, $params] = $this->buildFilters($query, $categoryId);
        $sql = self::SELECT . " WHERE {$where} ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, min($limit, 200)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return array_map([ProductFactory::class, 'fromRow'], $stmt->fetchAll());
    }

    public function countSearch(?string $query = null, ?int $categoryId = null): int
    {
        [$where, $params] = $this->buildFilters($query, $categoryId);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products p WHERE {$where}");
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function findById(int $id, bool $includeInactive = false): ?AbstractProduct
    {
        $sql = self::SELECT . ' WHERE p.id = :id' . ($includeInactive ? '' : ' AND p.is_active = 1');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? ProductFactory::fromRow($row) : null;
    }

    public function findBySlug(string $slug): ?AbstractProduct
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.slug = :slug AND p.is_active = 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? ProductFactory::fromRow($row) : null;
    }

    public function findByFarmer(?int $farmerId): array
    {
        if ($farmerId === null) {
            $stmt = $this->pdo->query(self::SELECT . ' WHERE p.is_active = 1 ORDER BY p.created_at DESC, p.id DESC');
        } else {
            $stmt = $this->pdo->prepare(self::SELECT . ' WHERE p.farmer_id = :farmer AND p.is_active = 1 ORDER BY p.created_at DESC, p.id DESC');
            $stmt->execute([':farmer' => $farmerId]);
        }
        return array_map([ProductFactory::class, 'fromRow'], $stmt->fetchAll());
    }

    public function save(AbstractProduct $product): int
    {
        $certificateId = $product instanceof BioProduct ? $this->certificateId($product->getCertificatEco()) : null;
        $params = [
            ':farmer_id' => $product->getFarmerId(),
            ':category_id' => $product->getCategoryId(),
            ':eco_certificate_id' => $certificateId,
            ':name' => $product->getName(),
            ':slug' => $product->getSlug(),
            ':description' => $product->getDescription(),
            ':base_price' => number_format($product->getBasePrice(), 2, '.', ''),
            ':stock' => $product->getStock(),
            ':unit' => $product->getUnit(),
            ':image_filename' => $product->getImageFilename(),
            ':now' => date('Y-m-d H:i:s'),
        ];

        if ($product->getId() === null) {
            // Notă: MySQL cu prepared statements native nu permite refolosirea aceluiași parametru numit.
            $params[':created_at'] = $params[':now'];
            $stmt = $this->pdo->prepare(
                'INSERT INTO products (farmer_id, category_id, eco_certificate_id, name, slug, description, base_price, stock, unit, image_filename, is_active, created_at, updated_at)
                 VALUES (:farmer_id, :category_id, :eco_certificate_id, :name, :slug, :description, :base_price, :stock, :unit, :image_filename, 1, :created_at, :now)'
            );
            $stmt->execute($params);
            $id = (int) $this->pdo->lastInsertId();
            $product->setId($id);
            return $id;
        }

        $params[':id'] = $product->getId();
        $stmt = $this->pdo->prepare(
            'UPDATE products SET farmer_id = :farmer_id, category_id = :category_id, eco_certificate_id = :eco_certificate_id,
                    name = :name, slug = :slug, description = :description, base_price = :base_price, stock = :stock,
                    unit = :unit, image_filename = :image_filename, updated_at = :now
             WHERE id = :id'
        );
        $stmt->execute($params);
        return (int) $product->getId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :id');
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            // Produsul apare în comenzi: îl arhivăm pentru a păstra istoricul (integritate referențială).
            $this->pdo->prepare('UPDATE products SET is_active = 0, updated_at = :now WHERE id = :id')
                ->execute([':id' => $id, ':now' => date('Y-m-d H:i:s')]);
            return false;
        }

        $this->pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
        return true;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = :slug AND id <> :except');
        $stmt->execute([':slug' => $slug, ':except' => $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
    }

    /**
     * @return array{0:string, 1:array<string, string|int>}
     */
    private function buildFilters(?string $query, ?int $categoryId): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        $query = $query !== null ? trim($query) : '';
        if ($query !== '') {
            // Caracterele speciale LIKE (% _) sunt escapate: căutarea este literală.
            $escaped = strtr(mb_substr($query, 0, 80), ['!' => '!!', '%' => '!%', '_' => '!_']);
            $where[] = "(p.name LIKE :q1 ESCAPE '!' OR p.description LIKE :q2 ESCAPE '!')";
            $params[':q1'] = '%' . $escaped . '%';
            $params[':q2'] = '%' . $escaped . '%';
        }
        if ($categoryId !== null) {
            $where[] = 'p.category_id = :category';
            $params[':category'] = $categoryId;
        }

        return [implode(' AND ', $where), $params];
    }

    private function certificateId(string $code): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM eco_certificates WHERE code = :code');
        $stmt->execute([':code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        $this->pdo->prepare('INSERT INTO eco_certificates (code) VALUES (:code)')->execute([':code' => $code]);
        return (int) $this->pdo->lastInsertId();
    }
}
