<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Comandă plasată de un utilizator. Totalul este calculat din linii (nu este stocat redundant – 3NF).
 */
final class Order
{
    public const STATUS_LABELS = [
        'pending' => 'În așteptarea plății',
        'paid' => 'Plătită',
        'cancelled' => 'Anulată',
    ];

    /**
     * @param list<array{product_id:int, product_name:string, slug:string, quantity:int, unit_price:float}> $items
     */
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $status,
        public readonly string $paymentProvider,
        public readonly ?string $paymentReference,
        public readonly string $createdAt,
        public readonly ?string $paidAt = null,
        public readonly array $items = [],
        public readonly ?string $customerName = null,
        public readonly ?string $customerEmail = null
    ) {
    }

    public function total(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item['unit_price'] * $item['quantity'];
        }
        return round($total, 2);
    }

    public function number(): string
    {
        return sprintf('AGRO-%s-%05d', substr($this->createdAt, 0, 4), $this->id);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
