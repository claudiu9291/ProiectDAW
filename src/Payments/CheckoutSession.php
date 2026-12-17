<?php
declare(strict_types=1);

namespace App\Payments;

/** Sesiune de plată: identificatorul, adresa paginii de plată, comanda asociată și dacă a fost plătită. */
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
