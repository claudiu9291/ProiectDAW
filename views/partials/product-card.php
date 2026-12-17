<?php
/** @var \App\Core\View $this */
/** @var \App\Models\AbstractProduct $product */
$isBio = $product instanceof \App\Models\BioProduct;
?>
<article class="product-card reveal">
    <a class="product-media" href="<?= e($this->url('/produs/' . $product->getSlug())) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e($this->url($product->getImagePath())) ?>" alt="<?= e($product->getName()) ?>" width="400" height="300" loading="lazy" class="product-img">
        <?php if ($isBio): ?>
            <span class="badge-eco"><i class="bi bi-award-fill" aria-hidden="true"></i> <?= e($product->getCertificatEco()) ?></span>
        <?php else: ?>
            <span class="badge-traditional"><i class="bi bi-house-heart" aria-hidden="true"></i> Tradițional</span>
        <?php endif; ?>
    </a>
    <div class="product-body">
        <p class="product-meta"><?= e($product->getCategoryName()) ?> · <?= e($product->getFarmName()) ?></p>
        <h3 class="product-title"><a href="<?= e($this->url('/produs/' . $product->getSlug())) ?>"><?= e($product->getName()) ?></a></h3>
        <div class="product-price-row">
            <div>
                <?php if ($product->getDiscountPercent() > 0): ?>
                    <span class="price-old"><?= e($this->money($product->getBasePrice())) ?></span>
                <?php endif; ?>
                <span class="price-final"><?= e($this->money($product->calculateFinalPrice())) ?></span>
                <span class="price-unit">/ <?= e($product->getUnit()) ?></span>
            </div>
            <?php if ($product->getDiscountPercent() > 0): ?>
                <span class="discount-pill">-<?= (int) $product->getDiscountPercent() ?>% ECO</span>
            <?php endif; ?>
        </div>
        <p class="product-stock <?= $product->isInStock() ? 'in-stock' : 'out-of-stock' ?>">
            <i class="bi bi-<?= $product->isInStock() ? 'check-circle' : 'x-circle' ?>" aria-hidden="true"></i>
            <?= $product->isInStock() ? e($product->getStock() . ' ' . $product->getUnit() . ' în stoc') : 'Stoc epuizat' ?>
        </p>
    </div>
</article>
