<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Order;

interface OrderRepositoryInterface
{
    /**
     * @param list<array{product_id:int, quantity:int, unit_price:float}> $items
     */
    public function create(int $userId, array $items, string $paymentProvider): int;

    public function setPaymentReference(int $orderId, string $reference): void;

    public function findById(int $orderId): ?Order;

    public function findByReference(string $reference): ?Order;

    /** Marchează comanda ca plătită și scade stocul (idempotent). Returnează true dacă starea s-a schimbat. */
    public function markPaid(int $orderId): bool;

    public function markCancelled(int $orderId): bool;

    /** @return list<Order> */
    public function findByUser(int $userId): array;

    /** @return list<Order> */
    public function latest(int $limit = 50): array;

    public function count(): int;

    public function revenue(): float;
}
