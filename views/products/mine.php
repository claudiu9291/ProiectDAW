<?php
/** @var \App\Core\View $this */
/** @var list<\App\Models\AbstractProduct> $products */
/** @var \App\Models\User $currentUser */
?>
<div class="container section">
    <div class="section-head">
        <div>
            <h1 class="page-title-sm"><?= $currentUser->isAdmin() ? 'Toate produsele' : 'Produsele mele' ?></h1>
            <p class="text-secondary mb-0"><?= $currentUser->isAdmin() ? 'Ca administrator poți edita sau șterge produsele oricărui fermier.' : 'Gestionează produsele fermei ' . e($currentUser->farmName) . '.' ?></p>
        </div>
        <?php if ($currentUser->isFarmer()): ?>
            <a class="btn btn-agro" href="<?= e($this->url('/produse/adauga')) ?>"><i class="bi bi-plus-circle" aria-hidden="true"></i> Adaugă produs</a>
        <?php endif; ?>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <i class="bi bi-box-seam" aria-hidden="true"></i>
            <h2>Nu ai încă produse publicate</h2>
            <p>Adaugă primul produs pentru a apărea în catalog.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table table-agro align-middle mb-0">
                <caption>Lista produselor (<?= count($products) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Imagine</th>
                        <th scope="col">Produs</th>
                        <?php if ($currentUser->isAdmin()): ?><th scope="col">Fermă</th><?php endif; ?>
                        <th scope="col">Tip</th>
                        <th scope="col" class="text-end">Preț bază</th>
                        <th scope="col" class="text-end">Preț final</th>
                        <th scope="col" class="text-end">Stoc</th>
                        <th scope="col" class="text-end">Acțiuni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><img src="<?= e($this->url($product->getImagePath())) ?>" alt="" width="64" height="48" class="table-thumb"></td>
                            <th scope="row"><a href="<?= e($this->url('/produs/' . $product->getSlug())) ?>"><?= e($product->getName()) ?></a><br><small class="text-secondary"><?= e($product->getCategoryName()) ?></small></th>
                            <?php if ($currentUser->isAdmin()): ?><td><?= e($product->getFarmName()) ?></td><?php endif; ?>
                            <td><span class="badge <?= $product->getType() === 'bio' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= e($product->getTypeLabel()) ?></span></td>
                            <td class="text-end"><?= e($this->money($product->getBasePrice())) ?></td>
                            <td class="text-end fw-semibold"><?= e($this->money($product->calculateFinalPrice())) ?></td>
                            <td class="text-end"><?= (int) $product->getStock() ?> <?= e($product->getUnit()) ?></td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e($this->url('/produse/' . $product->getId() . '/editare')) ?>" aria-label="Editează <?= e($product->getName()) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <form action="<?= e($this->url('/produse/' . $product->getId() . '/stergere')) ?>" method="post" data-confirm="Ștergi produsul „<?= e($product->getName()) ?>”?">
                                        <?= $this->csrfField() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Șterge <?= e($product->getName()) ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
