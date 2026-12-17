<?php
declare(strict_types=1);

namespace App\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Exceptions\PaymentFailedException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * Plata prin Stripe Checkout: clientul introduce cardul pe pagina Stripe, datele cardului
 * nu ajung niciodată pe serverul nostru. Starea plății este citită de la Stripe, nu din URL.
 */
final class StripeCheckoutGateway implements PaymentGatewayInterface
{
    private StripeClient $stripe;

    public function __construct(string $secretKey)
    {
        $this->stripe = new StripeClient($secretKey);
    }

    /** Cheile secrete Stripe încep cu sk_test_ (mod test) sau sk_live_. */
    public static function isValidKey(?string $key): bool
    {
        return is_string($key) && preg_match('/^sk_(test|live)_[A-Za-z0-9]{10,}$/', $key) === 1;
    }

    public function name(): string
    {
        return 'stripe';
    }

    public function createCheckout(int $orderId, array $items, string $customerEmail, string $successUrl, string $cancelUrl): CheckoutSession
    {
        $lineItems = array_map(static fn (array $item): array => [
            'quantity' => $item['quantity'],
            'price_data' => [
                'currency' => 'ron',
                'unit_amount' => (int) round($item['unit_price'] * 100),
                'product_data' => ['name' => $item['name']],
            ],
        ], $items);

        try {
            $session = $this->stripe->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => $lineItems,
                'customer_email' => $customerEmail,
                'client_reference_id' => (string) $orderId,
                'metadata' => ['order_id' => (string) $orderId],
                // Stripe înlocuiește {CHECKOUT_SESSION_ID} cu id-ul sesiunii la întoarcere.
                'success_url' => $successUrl . (str_contains($successUrl, '?') ? '&' : '?') . 'session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'expires_at' => time() + 1800,
            ], ['idempotency_key' => 'order-' . $orderId]);
        } catch (ApiErrorException $e) {
            throw new PaymentFailedException('Plata nu a putut fi inițiată: ' . $e->getMessage(), $e);
        }

        return $this->toSession($session);
    }

    public function retrieveCheckout(string $sessionId): CheckoutSession
    {
        try {
            return $this->toSession($this->stripe->checkout->sessions->retrieve($sessionId));
        } catch (ApiErrorException $e) {
            throw new PaymentFailedException('Plata nu a putut fi verificată la Stripe.', $e);
        }
    }

    private function toSession(\Stripe\Checkout\Session $session): CheckoutSession
    {
        $orderId = $session->metadata['order_id'] ?? $session->client_reference_id ?? null;
        return new CheckoutSession(
            (string) $session->id,
            (string) ($session->url ?? ''),
            is_numeric($orderId) ? (int) $orderId : null,
            $session->payment_status === 'paid'
        );
    }
}
