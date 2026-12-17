<?php
declare(strict_types=1);

namespace App\Payments;

final class CheckoutSession
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly ?int $orderId,
        public readonly bool $paid
    ) {
    }
}
