<?php
/** @var \App\Core\View $this */
/** @var list<array{type:string, message:string}> $flashes */
$icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-octagon-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'];
?>
<?php if (!empty($flashes)): ?>
    <div class="container flash-stack" role="status" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <?php $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info'; ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show flash-message" role="alert">
                <i class="bi bi-<?= $icons[$type] ?> me-2" aria-hidden="true"></i><?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Închide mesajul"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
