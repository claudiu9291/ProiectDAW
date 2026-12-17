<?php
/** @var \App\Core\View $this */
/** @var int $status */
/** @var string $title */
/** @var string $message */
$icon = match (true) {
    $status === 404 => 'signpost-split',
    $status === 403 => 'shield-lock',
    $status === 429 => 'hourglass-split',
    default => 'exclamation-triangle',
};
?>
<div class="container section error-page">
    <i class="bi bi-<?= $icon ?> error-icon animate-float" aria-hidden="true"></i>
    <p class="error-code"><?= (int) $status ?></p>
    <h1 class="page-title-sm"><?= e($title) ?></h1>
    <p class="text-secondary"><?= e($message) ?></p>
    <a class="btn btn-agro" href="<?= e($this->url('/')) ?>">Înapoi la pagina principală</a>
</div>
