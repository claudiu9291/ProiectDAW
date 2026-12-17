<?php
/** @var \App\Core\View $this */
/** @var list<\App\Models\AbstractProduct> $products */
/** @var list<array{id:int, name:string, slug:string, products:int}> $categories */
/** @var array{id:int, name:string, slug:string}|null $activeCategory */
/** @var string $query */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
$pageUrl = function (int $p) use ($query, $activeCategory): string {
    $params = array_filter(['q' => $query, 'categorie' => $activeCategory['slug'] ?? '', 'pagina' => $p > 1 ? (string) $p : '']);
    return $this->url('/produse') . ($params ? '?' . http_build_query($params) : '');
};
?>
<div class="page-hero">
    <div class="container">
        <h1 class="page-title"><?= e($activeCategory !== null ? $activeCategory['name'] : 'Catalog produse') ?></h1>
        <p class="page-lead">Produse bio certificate și produse tradiționale, direct de la fermierii români.</p>
        <form class="search-form" action="<?= e($this->url('/produse')) ?>" method="get" role="search">
            <?php if ($activeCategory !== null): ?>
                <input type="hidden" name="categorie" value="<?= e($activeCategory['slug']) ?>">
            <?php endif; ?>
            <label for="cautare" class="visually-hidden">Caută produse</label>
            <input id="cautare" type="search" name="q" class="form-control form-control-lg" placeholder="Caută: miere, mere, brânză…" value="<?= e($query) ?>" maxlength="80">
            <button class="btn btn-agro btn-lg" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Caută</button>
        </form>
    </div>
</div>

<div class="container section">
    <nav class="category-pills" aria-label="Filtrare după categorie">
        <a class="pill<?= $activeCategory === null ? ' active' : '' ?>" href="<?= e($this->url('/produse') . ($query !== '' ? '?q=' . rawurlencode($query) : '')) ?>">Toate categoriile</a>
        <?php foreach ($categories as $category): ?>
            <a class="pill<?= ($activeCategory['slug'] ?? '') === $category['slug'] ? ' active' : '' ?>"
               href="<?= e($this->url('/produse?' . http_build_query(array_filter(['categorie' => $category['slug'], 'q' => $query])))) ?>">
                <?= e($category['name']) ?> <span class="pill-count"><?= (int) $category['products'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <p class="results-count" aria-live="polite">
        <?= $total ?> <?= $total === 1 ? 'produs găsit' : 'produse găsite' ?><?= $query !== '' ? ' pentru „' . e($query) . '”' : '' ?>
    </p>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <i class="bi bi-search" aria-hidden="true"></i>
            <h2>Niciun produs nu corespunde căutării</h2>
            <p>Încearcă alt termen sau <a href="<?= e($this->url('/produse')) ?>">vezi toate produsele din catalog</a>.</p>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?= $this->renderPartial('partials/product-card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <nav class="mt-5" aria-label="Paginare catalog">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <li class="page-item<?= $p === $page ? ' active' : '' ?>">
                        <a class="page-link" href="<?= e($pageUrl($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>>Pagina <?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
