<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Payments\CheckoutSession;

/**
 * Procesatorul de plăți (Strategy): Stripe Checkout în mod real, sau procesatorul demonstrativ
 * atunci când nu este configurată nicio cheie Stripe (de exemplu la rularea locală, fără internet).
 */
interface PaymentGatewayInterface
{
    /** Numele salvat în comandă (orders.payment_provider). */
    public function name(): string;

    /**
     * Creează pagina de plată și întoarce sesiunea (id + adresa la care este redirecționat clientul).
     *
     * @param list<array{name:string, unit_price:float, quantity:int}> $items
     */
    public function createCheckout(int $orderId, array $items, string $customerEmail, string $successUrl, string $cancelUrl): CheckoutSession;

    /** Citește sesiunea direct de la procesator (sursa de adevăr pentru starea plății). */
    public function retrieveCheckout(string $sessionId): CheckoutSession;
}
