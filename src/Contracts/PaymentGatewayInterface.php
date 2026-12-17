<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Payments\CheckoutSession;

interface PaymentGatewayInterface
{
    public function name(): string;

    /** @param list<array{name:string, unit_price:float, quantity:int}> $items */
    public function createCheckout(int $orderId, array $items, string $customerEmail, string $successUrl, string $cancelUrl): CheckoutSession;

    public function retrieveCheckout(string $sessionId): CheckoutSession;
}
