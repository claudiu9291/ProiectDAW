<?php
/** @var \App\Core\View $this */
/** @var list<array{image:string, alt:string, title:string, text:string, link:string, cta:string}> $slides */
/** @var list<\App\Models\AbstractProduct> $featured */
/** @var list<array{id:int, name:string, slug:string, products:int}> $categories */
/** @var array{products:int, users:int} $stats */
$categoryIcons = ['miere-apicultura' => 'flower1', 'legume' => 'basket2', 'fructe' => 'apple', 'lactate' => 'cup-straw', 'oua' => 'egg'];
?>
<!-- Carusel de imagini (Bootstrap Carousel): autoplay, indicatori, controale, pauză la hover -->
<section class="hero-carousel" aria-label="Prezentare AgroLocal">
    <div id="caruselPrincipal" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-indicators">
            <?php foreach ($slides as $i => $slide): ?>
                <button type="button" data-bs-target="#caruselPrincipal" data-bs-slide-to="<?= $i ?>"<?= $i === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Imaginea <?= $i + 1 ?>: <?= e($slide['title']) ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($slides as $i => $slide): ?>
                <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
                    <img src="<?= e($this->url($slide['image'])) ?>" class="carousel-img" alt="<?= e($slide['alt']) ?>" width="1200" height="600"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                    <div class="carousel-caption">
                        <?php if ($i === 0): ?>
                            <h1 class="carousel-title animate-fade-up"><?= e($slide['title']) ?></h1>
                        <?php else: ?>
                            <h2 class="carousel-title animate-fade-up"><?= e($slide['title']) ?></h2>
                        <?php endif; ?>
                        <p class="carousel-text animate-fade-up delay-1"><?= e($slide['text']) ?></p>
                        <a class="btn btn-agro btn-lg animate-fade-up delay-2" href="<?= e($this->url($slide['link'])) ?>"><?= e($slide['cta']) ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#caruselPrincipal" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Imaginea anterioară</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#caruselPrincipal" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Imaginea următoare</span>
        </button>
    </div>
</section>

<section class="container section">
    <div class="row g-4 text-center">
        <div class="col-6 col-lg-3">
            <div class="feature-card reveal">
                <i class="bi bi-patch-check feature-icon" aria-hidden="true"></i>
                <h2 class="feature-title">Certificat RO-ECO</h2>
                <p class="feature-text">5% reducere automată la produsele bio.</p>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="feature-card reveal delay-1">
                <i class="bi bi-truck feature-icon" aria-hidden="true"></i>
                <h2 class="feature-title">Direct de la fermă</h2>
                <p class="feature-text">Fără intermediari, prețuri corecte.</p>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="feature-card reveal delay-2">
                <i class="bi bi-patch-check feature-icon" aria-hidden="true"></i>
                <h2 class="feature-title">Bio certificat</h2>
                <p class="feature-text">5% reducere automată pentru produsele RO-ECO.</p>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="feature-card reveal delay-3">
                <i class="bi bi-people feature-icon" aria-hidden="true"></i>
                <h2 class="feature-title"><span class="counter" data-count="<?= (int) $stats['products'] ?>"><?= (int) $stats['products'] ?></span> produse</h2>
                <p class="feature-text"><?= (int) $stats['users'] ?> membri în comunitate.</p>
            </div>
        </div>
    </div>
</section>

<section class="container section" aria-labelledby="titlu-categorii">
    <h2 id="titlu-categorii" class="section-title">Categorii de produse</h2>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-tile reveal" href="<?= e($this->url('/produse?categorie=' . rawurlencode($category['slug']))) ?>">
                <i class="bi bi-<?= e($categoryIcons[$category['slug']] ?? 'basket') ?>" aria-hidden="true"></i>
                <span><?= e($category['name']) ?></span>
                <small><?= (int) $category['products'] ?> produse</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section" aria-labelledby="titlu-recomandate">
    <div class="section-head">
        <h2 id="titlu-recomandate" class="section-title">Recoltă proaspătă, disponibilă acum</h2>
        <a class="link-arrow" href="<?= e($this->url('/produse')) ?>">Vezi tot catalogul de produse <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $product): ?>
            <?= $this->renderPartial('partials/product-card', ['product' => $product]) ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="section steps-section">
    <div class="container">
        <h2 class="section-title text-center">Cum funcționează AgroLocal</h2>
        <ol class="steps">
            <li class="step reveal"><span class="step-number">1</span><h3>Alegi produsele</h3><p>Filtrezi după categorie sau cauți direct produsul dorit.</p></li>
            <li class="step reveal delay-1"><span class="step-number">2</span><h3>Plătești online</h3><p>Alegi cantitatea și plătești cu cardul pe pagina securizată Stripe.</p></li>
            <li class="step reveal delay-2"><span class="step-number">3</span><h3>Fermierul livrează</h3><p>Comanda apare în istoricul tău, iar fermierul o pregătește.</p></li>
        </ol>
    </div>
</section>
