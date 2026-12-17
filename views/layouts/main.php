<?php
/** @var \App\Core\View $this */
/** @var string $content */
$pageTitle = $title === 'AgroLocal – Piața online a fermierilor români' || str_starts_with((string) $title, 'AgroLocal')
    ? (string) $title
    : $title . ' | AgroLocal';
$ogImageUrl = rtrim((string) $baseUrl, '/') . '/' . ltrim((string) $ogImage, '/');
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="robots" content="<?= $noindex ? 'noindex, nofollow' : 'index, follow' ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta name="theme-color" content="#1b4332">
    <meta name="author" content="AgroLocal">
    <link rel="icon" href="<?= e($this->asset('img/favicon.svg')) ?>" type="image/svg+xml">

    <!-- Previzualizare la distribuirea pe rețele sociale (Open Graph / Twitter) -->
    <meta property="og:locale" content="ro_RO">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="AgroLocal">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=Playfair+Display:wght@600;700&amp;display=swap">
    <!-- Stiluri proprii: 3 fișiere CSS separate -->
    <link rel="stylesheet" href="<?= e($this->asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e($this->asset('css/animations.css')) ?>">
    <link rel="stylesheet" href="<?= e($this->asset('css/responsive.css')) ?>">
<?php foreach ($jsonLd as $schema): ?>
    <script type="application/ld+json" nonce="<?= e($cspNonce) ?>"><?= $this->json($schema) ?></script>
<?php endforeach; ?>
</head>
<body>
    <a class="skip-link" href="#continut">Sari la conținutul principal</a>
    <?= $this->renderPartial('partials/header') ?>

    <main id="continut" class="site-main">
        <?= $this->renderPartial('partials/flash') ?>
        <?= $content ?>
    </main>

    <?= $this->renderPartial('partials/footer') ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" nonce="<?= e($cspNonce) ?>"></script>
    <script src="<?= e($this->asset('js/app.js')) ?>" nonce="<?= e($cspNonce) ?>" defer></script>
</body>
</html>
