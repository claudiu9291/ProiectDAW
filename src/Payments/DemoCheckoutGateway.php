<?php
declare(strict_types=1);

namespace App\Payments;

use App\Contracts\PaymentGatewayInterface;

/**
 * Procesator demonstrativ, folosit doar când STRIPE_SECRET_KEY nu este setată: permite testarea
 * fluxului de comandă fără internet. Plata este considerată reușită la întoarcere.
 * Pe site-ul publicat se setează cheia Stripe de test, iar plata trece prin Stripe Checkout.
 */
final class DemoCheckoutGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'demo';
    }

    public function createCheckout(int $orderId, array $items, string $customerEmail, string $successUrl, string $cancelUrl): CheckoutSession
    {
        $id = sprintf('demo_cs_%d_%s', $orderId, bin2hex(random_bytes(8)));
        $url = $successUrl . (str_contains($successUrl, '?') ? '&' : '?') . 'session_id=' . $id;
        return new CheckoutSession($id, $url, $orderId, false);
    }

    public function retrieveCheckout(string $sessionId): CheckoutSession
    {
        $valid = preg_match('/^demo_cs_(\d+)_[a-f0-9]{16}$/', $sessionId, $m) === 1;
        return new CheckoutSession($sessionId, '', $valid ? (int) $m[1] : null, $valid);
    }
}
