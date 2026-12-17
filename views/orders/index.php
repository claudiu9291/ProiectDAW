<?php
/** @var \App\Core\View $this */
/** @var list<\App\Models\Order> $orders */
$statusClass = ['pending' => 'text-bg-warning', 'paid' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'];
?>
<div class="container section">
    <h1 class="page-title-sm">Comenzile mele</h1>
    <p class="text-secondary">Istoricul comenzilor plasate pe AgroLocal.</p>

    <?php if ($orders === []): ?>
        <div class="empty-state">
            <i class="bi bi-receipt" aria-hidden="true"></i>
            <h2>Nu ai plasat încă nicio comandă</h2>
            <p><a href="<?= e($this->url('/produse')) ?>">Descoperă produsele fermierilor din catalog</a></p>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table table-agro align-middle mb-0">
                <caption>Comenzi (<?= count($orders) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Număr comandă</th>
                        <th scope="col">Data</th>
                        <th scope="col">Produse</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col">Plată</th>
                        <th scope="col">Stare</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <th scope="row"><?= e($order->number()) ?></th>
                            <td><?= e(date('d.m.Y H:i', (int) strtotime($order->createdAt))) ?></td>
                            <td>
                                <ul class="order-items">
                                    <?php foreach ($order->items as $item): ?>
                                        <li><?= (int) $item['quantity'] ?> × <a href="<?= e($this->url('/produs/' . $item['slug'])) ?>"><?= e($item['product_name']) ?></a> <span class="text-secondary">(<?= e($this->money($item['unit_price'])) ?>)</span></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td class="text-end fw-bold"><?= e($this->money($order->total())) ?></td>
                            <td><?= e((string) ($order->paymentProvider ?? '—')) ?></td>
                            <td><span class="badge <?= $statusClass[$order->status] ?? 'text-bg-light' ?>"><?= e($order->statusLabel()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
