<?php
/** @var \App\Core\View $this */
/** @var array<string, mixed> $old */
/** @var string $next */
/** @var string $appEnv */
?>
<div class="container section auth-wrapper">
    <div class="auth-card animate-fade-up">
        <h1 class="page-title-sm text-center">Autentificare</h1>
        <p class="text-center text-secondary">Intră în contul tău AgroLocal.</p>

        <form action="<?= e($this->url('/autentificare')) ?>" method="post" novalidate>
            <?= $this->csrfField() ?>
            <?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>

            <div class="mb-3">
                <label for="email" class="form-label">Adresă de email</label>
                <input id="email" name="email" type="email" class="form-control" required autocomplete="username" value="<?= e($old['email'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Parolă</label>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
            </div>

            <?= $this->renderPartial('partials/captcha') ?>

            <button type="submit" class="btn btn-agro w-100 btn-lg">Intră în cont</button>
        </form>
        <p class="text-center mt-3 mb-0">Nu ai cont? <a href="<?= e($this->url('/inregistrare')) ?>">Creează un cont gratuit</a></p>

        <?php if ($appEnv !== 'production'): ?>
            <details class="demo-accounts">
                <summary>Conturi demonstrative (mediu de dezvoltare)</summary>
                <p class="mb-1 small">Datele de autentificare pentru conturile de test (administrator, fermier, client) sunt în fișierul <code>README.md</code>, secțiunea „Conturi demo”.</p>
            </details>
        <?php endif; ?>
    </div>
</div>
