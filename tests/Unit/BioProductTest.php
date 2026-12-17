<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AbstractProduct;
use App\Models\BioProduct;
use App\Models\ProductFactory;
use App\Models\TraditionalProduct;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BioProductTest extends TestCase
{
    public function testCalculateFinalPriceAppliesEcoDiscount(): void
    {
        $produs = new BioProduct('Roșii Inimă de Bou', 20.00, 50, 'RO-ECO-101');
        $this->assertSame(19.00, $produs->calculateFinalPrice());
        $this->assertSame(5.0, $produs->getDiscountPercent());
    }

    public function testInvalidEcoCertificateThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BioProduct('Brânză de Burduf', 45.00, 10, 'CERT-INVALID');
    }

    public function testCertificateIsNormalizedToUppercase(): void
    {
        $produs = new BioProduct('Miere de tei', 30.00, 5, ' ro-eco-777 ');
        $this->assertSame('RO-ECO-777', $produs->getCertificatEco());
    }

    public function testTraditionalProductHasNoDiscount(): void
    {
        $produs = new TraditionalProduct('Brânză de burduf', 48.00, 15);
        $this->assertSame(48.00, $produs->calculateFinalPrice());
        $this->assertSame('traditional', $produs->getType());
    }

    public function testPolymorphismThroughAbstractClass(): void
    {
        /** @var list<AbstractProduct> $products */
        $products = [new BioProduct('Mere bio', 10.00, 1, 'RO-ECO-123'), new TraditionalProduct('Mere de grădină', 10.00, 1)];
        $prices = array_map(static fn (AbstractProduct $p): float => $p->calculateFinalPrice(), $products);
        $this->assertSame([9.50, 10.00], $prices);
        $this->assertContainsOnlyInstancesOf(AbstractProduct::class, $products);
    }

    public function testNameTooShortIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TraditionalProduct('Ou', 2.00, 1);
    }

    public function testNonPositivePriceIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TraditionalProduct('Lapte de vacă', 0.0, 10);
    }

    public function testNegativeStockIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TraditionalProduct('Lapte de vacă', 7.0, -1);
    }

    public function testSlugifyTransliteratesRomanianDiacritics(): void
    {
        $this->assertSame('branza-de-burduf-traditionala', AbstractProduct::slugify('Brânză de Burduf Tradițională'));
        $this->assertSame('oua-de-tara-10-bucati', AbstractProduct::slugify('Ouă de Țară (10 bucăți)'));
    }

    public function testImageFilenameRejectsPathTraversal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new TraditionalProduct('Cartofi noi', 4.0, 10))->setImageFilename('../../.env');
    }

    public function testFactoryCreatesCorrectSubclass(): void
    {
        $this->assertInstanceOf(BioProduct::class, ProductFactory::create('Miere bio', 40.0, 3, 'RO-ECO-451'));
        $this->assertInstanceOf(TraditionalProduct::class, ProductFactory::create('Miere de casă', 40.0, 3, ''));
        $this->assertInstanceOf(TraditionalProduct::class, ProductFactory::create('Miere de casă', 40.0, 3, null));
    }
}
