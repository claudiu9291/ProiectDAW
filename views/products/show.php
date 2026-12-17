<?php
/** @var \App\Core\View $this */
/** @var \App\Models\AbstractProduct $product */
/** @var bool $canManage */
/** @var list<\App\Models\AbstractProduct> $related */
/** @var \App\Models\User|null $currentUser */
$isBio = $product instanceof \App\Models\BioProduct;
$maxQty = min(20, $product->getStock());
?>
<div class="container section">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e($this->url('/')) ?>">Acasă</a></li>
            <li class="breadcrumb-item"><a href="<?= e($this->url('/produse')) ?>">Produse</a></li>
            <li class="breadcrumb-item"><a href="<?= e($this->url('/produse?categorie=' . rawurlencode((string) $product->getCategorySlug()))) ?>"><?= e($product->getCategoryName()) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($product->getName()) ?></li>
        </ol>
    </nav>

    <div class="row g-5">
        <div class="col-lg-6">
            <div class="product-detail-media animate-zoom-in">
                <img src="<?= e($this->url($product->getImagePath())) ?>" alt="<?= e($product->getName()) ?>" width="800" height="600" class="img-fluid">
                <?php if ($isBio): ?>
                    <span class="badge-eco"><i class="bi bi-award-fill" aria-hidden="true"></i> <?= e($product->getCertificatEco()) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <p class="product-meta"><?= e($product->getTypeLabel()) ?> · <?= e($product->getCategoryName()) ?></p>
            <h1 class="product-detail-title"><?= e($product->getName()) ?></h1>
            <p class="product-farm"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($product->getFarmName()) ?><?= $product->getLocality() ? ' – ' . e($product->getLocality()) : '' ?></p>

            <div class="price-box">
                <?php if ($product->getDiscountPercent() > 0): ?>
                    <span class="price-old"><?= e($this->money($product->getBasePrice())) ?></span>
                <?php endif; ?>
                <span class="price-final price-lg"><?= e($this->money($product->calculateFinalPrice())) ?></span>
                <span class="price-unit">/ <?= e($product->getUnit()) ?></span>
                <?php if ($product->getDiscountPercent() > 0): ?>
                    <span class="discount-pill">-<?= (int) $product->getDiscountPercent() ?>% ECO</span>
                <?php endif; ?>
            </div>

            <p class="product-description"><?= nl2br(e($product->getDescription())) ?></p>

            <?php if (!$product->isInStock()): ?>
                <div class="alert alert-secondary">Produsul nu mai este în stoc momentan.</div>
            <?php elseif ($currentUser === null): ?>
                <div class="buy-box">
                    <p class="mb-2">Pentru a cumpăra acest produs trebuie să ai un cont.</p>
                    <a class="btn btn-agro" href="<?= e($this->url('/autentificare?next=' . rawurlencode('/produs/' . $product->getSlug()))) ?>">Autentifică-te pentru a cumpăra</a>
                    <a class="btn btn-outline-agro" href="<?= e($this->url('/inregistrare')) ?>">Creează un cont nou</a>
                </div>
            <?php else: ?>
                <form class="buy-box" action="<?= e($this->url('/checkout')) ?>" method="post">
                    <?= $this->csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product->getId() ?>">
                    <label for="cantitate" class="form-label fw-semibold">Cantitate (<?= e($product->getUnit()) ?>)</label>
                    <div class="d-flex flex-wrap gap-2">
                        <input id="cantitate" type="number" name="quantity" class="form-control qty-input" value="1" min="1" max="<?= $maxQty ?>" required>
                        <button type="submit" class="btn btn-stripe flex-grow-1">
                            <i class="bi bi-credit-card" aria-hidden="true"></i> Plătește online cu cardul
                        </button>
                    </div>
                    <p class="form-text mb-0"><i class="bi bi-lock" aria-hidden="true"></i> Plata se face pe pagina securizată Stripe Checkout; datele cardului nu ajung la noi.</p>
                </form>
            <?php endif; ?>

            <?php if ($canManage): ?>
                <div class="manage-box">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= e($this->url('/produse/' . $product->getId() . '/editare')) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Editează produsul</a>
                    <form action="<?= e($this->url('/produse/' . $product->getId() . '/stergere')) ?>" method="post" data-confirm="Sigur vrei să ștergi acest produs?">
                        <?= $this->csrfField() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash" aria-hidden="true"></i> Șterge produsul</button>
                    </form>
                </div>
            <?php endif; ?>

            <h2 class="h5 mt-4">Detalii produs</h2>
            <table class="table table-sm spec-table">
                <caption class="visually-hidden">Specificațiile produsului</caption>
                <tbody>
                    <tr><th scope="row">Categorie</th><td><?= e($product->getCategoryName()) ?></td></tr>
                    <tr><th scope="row">Producător</th><td><?= e($product->getFarmName()) ?></td></tr>
                    <tr><th scope="row">Localitate</th><td><?= e($product->getLocality() ?? '—') ?></td></tr>
                    <tr><th scope="row">Certificare</th><td><?= $isBio ? e($product->getCertificatEco()) : 'Produs tradițional (necertificat)' ?></td></tr>
                    <tr><th scope="row">Preț de bază</th><td><?= e($this->money($product->getBasePrice())) ?></td></tr>
                    <tr><th scope="row">Reducere</th><td><?= (int) $product->getDiscountPercent() ?>%</td></tr>
                    <tr><th scope="row">Stoc disponibil</th><td><?= (int) $product->getStock() ?> <?= e($product->getUnit()) ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($related !== []): ?>
        <section class="section" aria-labelledby="titlu-similare">
            <h2 id="titlu-similare" class="section-title">Alte produse din aceeași categorie</h2>
            <div class="product-grid">
                <?php foreach (array_slice($related, 0, 3) as $item): ?>
                    <?= $this->renderPartial('partials/product-card', ['product' => $item]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
