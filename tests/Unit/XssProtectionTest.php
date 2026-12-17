<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\TraditionalProduct;
use App\Security\InputSanitizer;
use PHPUnit\Framework\TestCase;

final class XssProtectionTest extends TestCase
{
    public function testTagsAndControlCharactersAreRemovedFromInput(): void
    {
        $this->assertSame('alert(1)Miere', InputSanitizer::plainText("<script>alert(1)</script>Miere\x00"));
        $this->assertSame('Ferma Ion', InputSanitizer::singleLine("<b>Ferma</b>\n  <img src=x onerror=alert(1)>Ion"));
        $this->assertSame("rândul 1\nrândul 2", InputSanitizer::plainText("rândul 1\nrândul 2"));
    }

    public function testProductTextIsStoredWithoutHtml(): void
    {
        $product = new TraditionalProduct('<script>alert(1)</script>Ouă de țară', 18.00, 10);
        $product->setDescription('<img src=x onerror="alert(1)">Proaspete');

        $this->assertSame('alert(1)Ouă de țară', $product->getName());
        $this->assertSame('Proaspete', $product->getDescription());
    }

    public function testOutputEscapingNeutralizesHtmlAndAttributes(): void
    {
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        $this->assertSame('&apos; onmouseover=&apos;alert(1)', e("' onmouseover='alert(1)"));
    }
}
