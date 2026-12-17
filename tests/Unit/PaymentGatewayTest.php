<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Payments\DemoCheckoutGateway;
use App\Payments\StripeCheckoutGateway;
use PHPUnit\Framework\TestCase;

final class PaymentGatewayTest extends TestCase
{
    public function testOnlyRealStripeSecretKeysEnableStripe(): void
    {
        $this->assertTrue(StripeCheckoutGateway::isValidKey('sk_test_' . str_repeat('a1B2', 6)));
        $this->assertFalse(StripeCheckoutGateway::isValidKey(null));
        $this->assertFalse(StripeCheckoutGateway::isValidKey(''));
        $this->assertFalse(StripeCheckoutGateway::isValidKey('pk_test_' . str_repeat('a', 24)));
        $this->assertFalse(StripeCheckoutGateway::isValidKey('sk_test_<script>'));
    }

    public function testStripeGatewayBuildsWithoutNetworkAccess(): void
    {
        $this->assertSame('stripe', (new StripeCheckoutGateway('sk_test_' . str_repeat('x', 24)))->name());
    }

    public function testDemoSessionRoundTrip(): void
    {
        $gateway = new DemoCheckoutGateway();
        $session = $gateway->createCheckout(42, [['name' => 'Miere', 'unit_price' => 42.75, 'quantity' => 1]], 'a@b.ro', 'http://localhost/checkout/succes', 'http://localhost/checkout/anulat');

        $this->assertStringStartsWith('http://localhost/checkout/succes?session_id=demo_cs_42_', $session->url);
        $confirmed = $gateway->retrieveCheckout($session->id);
        $this->assertTrue($confirmed->paid);
        $this->assertSame(42, $confirmed->orderId);
        $this->assertFalse($gateway->retrieveCheckout('cs_live_fake')->paid);
    }
}
