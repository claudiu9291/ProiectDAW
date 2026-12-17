<?php
/** @var \App\Core\View $this */
/** @var \App\Models\User|null $currentUser */
?>
<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg" aria-label="Navigație principală">
        <div class="container">
            <a class="navbar-brand brand" href="<?= e($this->url('/')) ?>">
                <img src="<?= e($this->asset('img/favicon.svg')) ?>" alt="" width="36" height="36" class="brand-logo">
                <span class="brand-name">AgroLocal</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#meniu-principal"
                    aria-controls="meniu-principal" aria-expanded="false" aria-label="Deschide meniul">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="meniu-principal">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link<?= $this->isActive('/') ? ' active' : '' ?>" href="<?= e($this->url('/')) ?>"<?= $this->isActive('/') ? ' aria-current="page"' : '' ?>>Acasă</a></li>
                    <li class="nav-item"><a class="nav-link<?= $this->isActive('/produs') ? ' active' : '' ?>" href="<?= e($this->url('/produse')) ?>">Produse</a></li>
                    <li class="nav-item"><a class="nav-link<?= $this->isActive('/despre') ? ' active' : '' ?>" href="<?= e($this->url('/despre')) ?>">Despre noi</a></li>
                    <?php if ($currentUser !== null && $currentUser->can('product.manage_own')): ?>
                        <li class="nav-item"><a class="nav-link<?= $this->isActive('/fermier') ? ' active' : '' ?>" href="<?= e($this->url('/fermier/produse')) ?>"><?= $currentUser->isAdmin() ? 'Toate produsele' : 'Produsele mele' ?></a></li>
                    <?php endif; ?>
                    <?php if ($currentUser !== null): ?>
                        <li class="nav-item"><a class="nav-link<?= $this->isActive('/comenzi') ? ' active' : '' ?>" href="<?= e($this->url('/comenzi')) ?>">Comenzile mele</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser !== null && $currentUser->can('admin.access')): ?>
                        <li class="nav-item"><a class="nav-link<?= $this->isActive('/admin') ? ' active' : '' ?>" href="<?= e($this->url('/admin')) ?>"><i class="bi bi-speedometer2" aria-hidden="true"></i> Administrare</a></li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2">
                    <?php if ($currentUser === null): ?>
                        <a class="btn btn-outline-agro btn-sm" href="<?= e($this->url('/autentificare')) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Autentificare</a>
                        <a class="btn btn-agro btn-sm" href="<?= e($this->url('/inregistrare')) ?>">Creează cont</a>
                    <?php else: ?>
                        <?php if ($currentUser->isFarmer()): ?>
                            <a class="btn btn-agro btn-sm" href="<?= e($this->url('/produse/adauga')) ?>"><i class="bi bi-plus-circle" aria-hidden="true"></i> Adaugă produs</a>
                        <?php endif; ?>
                        <span class="user-chip" title="<?= e($currentUser->email) ?>">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <?= e($currentUser->name) ?>
                            <span class="role-badge role-<?= e($currentUser->role->value) ?>"><?= e($currentUser->role->label()) ?></span>
                        </span>
                        <form action="<?= e($this->url('/deconectare')) ?>" method="post" class="d-inline">
                            <?= $this->csrfField() ?>
                            <button type="submit" class="btn btn-link btn-sm text-danger p-0 px-lg-2">Deconectare</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
