<?php
/** @var \App\Core\View $this */
/** @var array{users:int, products:int, orders:int, revenue:float} $stats */
/** @var list<\App\Models\User> $users */
/** @var list<\App\Models\Order> $orders */
/** @var list<\App\Models\Role> $roles */
/** @var \App\Models\User $currentUser */
$statusClass = ['pending' => 'text-bg-warning', 'paid' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
?>
<div class="container section">
    <div class="section-head">
        <h1 class="page-title-sm">Panou de administrare</h1>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-agro" href="<?= e($this->url('/fermier/produse')) ?>"><i class="bi bi-box-seam" aria-hidden="true"></i> Gestionează produsele</a>
            <a class="btn btn-agro" href="<?= e($this->url('/admin/jurnal')) ?>"><i class="bi bi-journal-text" aria-hidden="true"></i> Jurnal de activitate</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="stat-tile reveal"><span class="stat-label">Utilizatori</span><span class="stat-value"><?= (int) $stats['users'] ?></span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-tile reveal delay-1"><span class="stat-label">Produse active</span><span class="stat-value"><?= (int) $stats['products'] ?></span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-tile reveal delay-2"><span class="stat-label">Comenzi</span><span class="stat-value"><?= (int) $stats['orders'] ?></span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-tile reveal delay-3"><span class="stat-label">Încasări confirmate</span><span class="stat-value"><?= e($this->money($stats['revenue'])) ?></span></div></div>
    </div>

    <h2 class="section-title">Utilizatori și roluri</h2>
    <div class="table-responsive table-card mb-5">
        <table class="table table-agro align-middle mb-0">
            <caption>Schimbarea rolului modifică imediat drepturile de acces ale utilizatorului.</caption>
            <thead>
                <tr><th scope="col">#</th><th scope="col">Nume</th><th scope="col">Email</th><th scope="col">Fermă</th><th scope="col">Rol</th><th scope="col">Înregistrat</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int) $user->id ?></td>
                        <th scope="row"><?= e($user->name) ?></th>
                        <td><?= e($user->email) ?></td>
                        <td><?= e($user->farmName ?? '—') ?></td>
                        <td>
                            <form class="role-form" action="<?= e($this->url('/admin/utilizatori/' . $user->id . '/rol')) ?>" method="post">
                                <?= $this->csrfField() ?>
                                <label class="visually-hidden" for="rol-<?= (int) $user->id ?>">Rolul lui <?= e($user->name) ?></label>
                                <select id="rol-<?= (int) $user->id ?>" name="role" class="form-select form-select-sm"<?= $user->id === $currentUser->id ? ' disabled' : '' ?>>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= e($role->value) ?>"<?= $user->role === $role ? ' selected' : '' ?>><?= e($role->label()) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($user->id !== $currentUser->id): ?>
                                    <button type="submit" class="btn btn-sm btn-outline-agro">Salvează</button>
                                <?php endif; ?>
                            </form>
                        </td>
                        <td><?= e($user->createdAt !== null ? date('d.m.Y', (int) strtotime($user->createdAt)) : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Ultimele comenzi</h2>
    <div class="table-responsive table-card">
        <table class="table table-agro align-middle mb-0">
            <caption>Ultimele 20 de comenzi din platformă</caption>
            <thead>
                <tr><th scope="col">Comandă</th><th scope="col">Client</th><th scope="col">Data</th><th scope="col">Produse</th><th scope="col" class="text-end">Total</th><th scope="col">Stare</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <th scope="row"><?= e($order->number()) ?></th>
                        <td><?= e($order->customerName) ?><br><small class="text-secondary"><?= e($order->customerEmail) ?></small></td>
                        <td><?= e(date('d.m.Y H:i', (int) strtotime($order->createdAt))) ?></td>
                        <td><?= e(implode(', ', array_map(static fn (array $i): string => $i['quantity'] . ' × ' . $i['product_name'], $order->items))) ?></td>
                        <td class="text-end fw-semibold"><?= e($this->money($order->total())) ?></td>
                        <td><span class="badge <?= $statusClass[$order->status] ?? 'text-bg-light' ?>"><?= e($order->statusLabel()) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
