<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Config\Database;
use App\Models\BioProduct;
use App\Models\ProductFactory;
use App\Models\TraditionalProduct;
use App\Repositories\PdoOrderRepository;
use App\Repositories\PdoProductRepository;
use App\Repositories\PdoUserRepository;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Teste de integrare pe o bază SQLite în memorie, creată din database/schema.sqlite.sql.
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class RepositoryTest extends TestCase
{
    private PDO $pdo;
    private PdoProductRepository $products;
    private PdoOrderRepository $orders;

    protected function setUp(): void
    {
        $this->pdo = Database::fromDsn('sqlite::memory:', null, null, dirname(__DIR__, 2) . '/database/schema.sqlite.sql');
        $this->products = new PdoProductRepository($this->pdo);
        $this->orders = new PdoOrderRepository($this->pdo);
    }

    public function testSeedDataIsLoadedAndHydratedIntoCorrectClasses(): void
    {
        $this->assertSame(5, $this->products->count());

        $honey = $this->products->findBySlug('miere-bio-de-salcam');
        $this->assertInstanceOf(BioProduct::class, $honey);
        $this->assertSame(42.75, $honey->calculateFinalPrice());
        $this->assertSame('Ferma Bio Hărman', $honey->getFarmName());
        $this->assertSame('Hărman, jud. Brașov', $honey->getLocality());

        $cheese = $this->products->findBySlug('branza-de-burduf-traditionala');
        $this->assertInstanceOf(TraditionalProduct::class, $cheese);
    }

    public function testSearchIsParameterizedAndImmuneToSqlInjection(): void
    {
        $this->assertCount(1, $this->products->search('miere'));

        // Payload clasic de SQL injection: tratat ca text literal, nu ca SQL
        $this->assertSame([], $this->products->search("' OR '1'='1"));
        $this->assertSame([], $this->products->search("x'; DROP TABLE products; --"));
        $this->assertSame(5, $this->products->count(), 'Tabelul products trebuie să rămână intact.');

        // Caracterele wildcard LIKE sunt escapate
        $this->assertSame([], $this->products->search('%'));
    }

    public function testCreateUpdateAndDeleteProduct(): void
    {
        $product = ProductFactory::create('Cartofi noi de Brașov', 4.20, 300, 'RO-ECO-999');
        $product->setFarmer(2);
        $product->setCategory(2);
        $product->setSlug('cartofi-noi-de-brasov');
        $product->setImageFilename('default_tomatoes.jpg');
        $id = $this->products->save($product);

        $saved = $this->products->findById($id);
        $this->assertInstanceOf(BioProduct::class, $saved);
        $this->assertSame('RO-ECO-999', $saved->getCertificatEco());

        $saved->setStock(250);
        $this->products->save($saved);
        $this->assertSame(250, $this->products->findById($id)->getStock());

        $this->assertTrue($this->products->delete($id));
        $this->assertNull($this->products->findById($id, true));
    }

    public function testProductWithOrdersIsArchivedInsteadOfDeleted(): void
    {
        $this->assertFalse($this->products->delete(1)); // apare în comanda demo
        $this->assertNull($this->products->findById(1));
        $this->assertNotNull($this->products->findById(1, true));
    }

    public function testOrderLifecycleDecrementsStockOnlyOnce(): void
    {
        $orderId = $this->orders->create(3, [['product_id' => 2, 'quantity' => 4, 'unit_price' => 19.00]], 'demo');
        $this->orders->setPaymentReference($orderId, 'demo_cs_test0000000000000000aa');

        $order = $this->orders->findByReference('demo_cs_test0000000000000000aa');
        $this->assertTrue($order->isPending());
        $this->assertSame(76.0, $order->total());

        $this->assertTrue($this->orders->markPaid($orderId));
        $this->assertFalse($this->orders->markPaid($orderId), 'A doua confirmare nu trebuie să mai scadă stocul.');
        $this->assertSame(96, $this->products->findById(2)->getStock());
        $this->assertTrue($this->orders->findById($orderId)->isPaid());
    }

    public function testUserRepositoryFindsSeededAccounts(): void
    {
        $users = new PdoUserRepository($this->pdo);
        $farmer = $users->findByEmail('FERMIER@agrolocal.ro');

        $this->assertNotNull($farmer);
        $this->assertTrue($farmer->isFarmer());
        $this->assertSame('Ferma Bio Hărman', $farmer->farmName);
        $this->assertSame(4, $users->count());
    }

    public function testForeignKeysAreEnforced(): void
    {
        $this->expectException(\PDOException::class);
        $this->pdo->exec("INSERT INTO products (farmer_id, category_id, name, slug, base_price, stock, image_filename) VALUES (999, 1, 'X', 'x', 1, 1, 'x.jpg')");
    }
}
