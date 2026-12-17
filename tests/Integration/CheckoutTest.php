<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Config\Database;
use App\Contracts\PaymentGatewayInterface;
use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Payments\CheckoutSession;
use App\Payments\DemoCheckoutGateway;
use App\Security\CsrfProtection;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Fluxul complet de cumpărare: comandă -> pagina de plată -> confirmare verificată pe server -> stoc.
 * Fără cheie Stripe se folosește procesatorul demonstrativ; Stripe este înlocuit în teste printr-un dublu.
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class CheckoutTest extends TestCase
{
    private App $app;
    private PDO $pdo;
    private string $storage;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->storage = sys_get_temp_dir() . '/agrolocal-checkout-' . bin2hex(random_bytes(4));
        putenv('STORAGE_PATH=' . $this->storage);
        require_once dirname(__DIR__, 2) . '/bootstrap.php';
        $this->app = new App(dirname(__DIR__, 2));
        $this->pdo = Database::fromDsn('sqlite::memory:', null, null, dirname(__DIR__, 2) . '/database/schema.sqlite.sql');
        $this->app->container()->instance(PDO::class, $this->pdo);
    }

    protected function tearDown(): void
    {
        putenv('STORAGE_PATH');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->storage, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        @rmdir($this->storage);
    }

    private function request(string $method, string $path, array $body = [], array $server = [], ?string $raw = null): Response
    {
        if ($method === 'POST' && $raw === null) {
            $_SESSION[CsrfProtection::SESSION_KEY] ??= bin2hex(random_bytes(32));
            $body[CsrfProtection::FIELD] = $_SESSION[CsrfProtection::SESSION_KEY];
        }
        $uri = parse_url($path);
        parse_str($uri['query'] ?? '', $query);
        return $this->app->handle(new Request($method, $uri['path'] ?? '/', $query, $body, [], [
            'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SCRIPT_NAME' => '/index.php',
        ] + $server, $raw));
    }

    private function stock(int $productId): int
    {
        return (int) $this->pdo->query('SELECT stock FROM products WHERE id = ' . $productId)->fetchColumn();
    }

    private function orderStatus(int $orderId): string
    {
        return (string) $this->pdo->query('SELECT status FROM orders WHERE id = ' . $orderId)->fetchColumn();
    }

    private function lastOrderId(): int
    {
        return (int) $this->pdo->query('SELECT MAX(id) FROM orders')->fetchColumn();
    }

    /** Clientul cumpără 2 kg de roșii; întoarce adresa de întoarcere de la plată. */
    private function buyTomatoes(int $quantity = 2): string
    {
        $_SESSION['_user_id'] = 3;
        $response = $this->request('POST', '/checkout', ['product_id' => '2', 'quantity' => (string) $quantity]);
        $this->assertSame(303, $response->status);
        return (string) $response->header('Location');
    }

    public function testCustomerPaysAndStockDecreases(): void
    {
        $returnUrl = $this->buyTomatoes();
        $this->assertStringStartsWith('http://localhost/checkout/succes?session_id=demo_cs_', $returnUrl);
        $orderId = $this->lastOrderId();
        $this->assertSame('pending', $this->orderStatus($orderId));
        $this->assertSame(100, $this->stock(2));

        $back = $this->request('GET', $returnUrl);
        $this->assertSame('/comenzi', $back->header('Location'));
        $this->assertSame('paid', $this->orderStatus($orderId));
        $this->assertSame(98, $this->stock(2));

        $this->assertStringContainsString('Plătită', $this->request('GET', '/comenzi')->body);
        $this->assertStringContainsString('PAYMENT_CONFIRMED', (string) file_get_contents($this->storage . '/logs/activity.log'));
    }

    public function testConfirmingTwiceDoesNotChargeStockTwice(): void
    {
        $returnUrl = $this->buyTomatoes();
        $this->request('GET', $returnUrl);
        $this->request('GET', $returnUrl);

        $this->assertSame(98, $this->stock(2));
    }

    public function testAnotherUserCannotConfirmSomeoneElsesPayment(): void
    {
        $returnUrl = $this->buyTomatoes();
        $_SESSION['_user_id'] = 2;

        $this->assertSame(404, $this->request('GET', $returnUrl)->status);
        $this->assertSame('pending', $this->orderStatus($this->lastOrderId()));
    }

    public function testForgedSessionIdIsNotAccepted(): void
    {
        $this->buyTomatoes();
        $this->assertSame(404, $this->request('GET', '/checkout/succes?session_id=demo_cs_1_0000000000000000')->status);
        $this->assertSame(404, $this->request('GET', '/checkout/succes?session_id=' . rawurlencode("' OR 1=1--"))->status);
    }

    public function testUnpaidSessionLeavesOrderPending(): void
    {
        $this->app->container()->instance(PaymentGatewayInterface::class, new class extends \stdClass implements PaymentGatewayInterface {
            public function name(): string { return 'stripe'; }
            public function createCheckout(int $orderId, array $items, string $customerEmail, string $successUrl, string $cancelUrl): CheckoutSession
            {
                return new CheckoutSession('cs_test_' . $orderId . 'abcdefgh', 'https://checkout.stripe.com/c/pay/cs_test', $orderId, false);
            }
            public function retrieveCheckout(string $sessionId): CheckoutSession
            {
                return new CheckoutSession($sessionId, '', (int) substr($sessionId, 8), false);
            }
        });

        $this->assertStringStartsWith('https://checkout.stripe.com/', $this->buyTomatoes());
        $orderId = $this->lastOrderId();
        $this->request('GET', '/checkout/succes?session_id=cs_test_' . $orderId . 'abcdefgh');

        $this->assertSame('pending', $this->orderStatus($orderId));
        $this->assertSame(100, $this->stock(2));
    }

    public function testQuantityAboveStockIsRefused(): void
    {
        $_SESSION['_user_id'] = 3;
        $response = $this->request('POST', '/checkout', ['product_id' => '4', 'quantity' => '16']);

        $this->assertSame('/produs/branza-de-burduf-traditionala', $response->header('Location'));
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn());
    }

    public function testCancelledPaymentCancelsTheOrder(): void
    {
        $this->buyTomatoes();
        $orderId = $this->lastOrderId();
        $this->request('GET', '/checkout/anulat?comanda=' . $orderId);

        $this->assertSame('cancelled', $this->orderStatus($orderId));
        $this->assertSame(100, $this->stock(2));
    }

    public function testGuestMustLogInBeforeBuying(): void
    {
        $response = $this->request('POST', '/checkout', ['product_id' => '2', 'quantity' => '1']);
        $this->assertStringStartsWith('/autentificare', (string) $response->header('Location'));
    }

    private function webhook(string $payload, string $secret): Response
    {
        $time = time();
        $signature = hash_hmac('sha256', $time . '.' . $payload, $secret);
        return $this->request('POST', '/stripe/webhook', [], ['HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}"], $payload);
    }

    public function testSignedWebhookConfirmsThePayment(): void
    {
        $this->buyTomatoes();
        $orderId = $this->lastOrderId();
        $reference = (string) $this->pdo->query('SELECT payment_reference FROM orders WHERE id = ' . $orderId)->fetchColumn();
        $payload = (string) json_encode([
            'id' => 'evt_test', 'object' => 'event', 'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => $reference, 'object' => 'checkout.session', 'payment_status' => 'paid']],
        ]);

        $this->assertSame(400, $this->webhook($payload, 'whsec_alt_secret')->status);
        $this->assertSame('pending', $this->orderStatus($orderId));

        $this->assertSame(200, $this->webhook($payload, 'whsec_test_secret')->status);
        $this->assertSame('paid', $this->orderStatus($orderId));
        $this->assertSame(98, $this->stock(2));
    }

    public function testDemoGatewayIsUsedWithoutAStripeKey(): void
    {
        $this->request('GET', '/');
        $this->assertInstanceOf(DemoCheckoutGateway::class, $this->app->container()->get(PaymentGatewayInterface::class));
    }
}
