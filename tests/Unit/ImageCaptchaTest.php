<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Session;
use App\Security\ImageCaptcha;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

final class ImageCaptchaTest extends TestCase
{
    private ImageCaptcha $captcha;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->captcha = new ImageCaptcha(new Session());
    }

    public function testCorrectCodeIsAcceptedCaseInsensitive(): void
    {
        $code = $this->captcha->generate();
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{5}$/', $code);
        $this->assertTrue($this->captcha->verify(' ' . strtolower($code) . ' '));
    }

    public function testWrongCodeIsRejected(): void
    {
        $this->captcha->generate();
        $this->assertFalse($this->captcha->verify('AAAAA1'));
    }

    public function testCodeCanBeUsedOnlyOnce(): void
    {
        $code = $this->captcha->generate();
        $this->assertTrue($this->captcha->verify($code));
        $this->assertFalse($this->captcha->verify($code));
    }

    public function testAWrongGuessBurnsTheCode(): void
    {
        $code = $this->captcha->generate();
        $this->captcha->verify('ZZZZZ');
        $this->assertFalse($this->captcha->verify($code));
    }

    public function testExpiredCodeIsRejected(): void
    {
        $code = $this->captcha->generate();
        $_SESSION['_captcha']['expires'] = time() - 1;
        $this->assertFalse($this->captcha->verify($code));
    }

    public function testCodeIsNotStoredInPlainText(): void
    {
        $code = $this->captcha->generate();
        $this->assertStringNotContainsString($code, (string) json_encode($_SESSION));
    }

    public function testNoCodeMeansNothingIsAccepted(): void
    {
        $this->assertFalse($this->captcha->verify('ABCDE'));
        $this->assertFalse($this->captcha->verify(null));
    }

    #[RequiresPhpExtension('gd')]
    public function testImageIsAValidPng(): void
    {
        $png = $this->captcha->render($this->captcha->generate());
        $size = getimagesizefromstring($png);

        $this->assertSame([180, 60], [$size[0], $size[1]]);
        $this->assertSame('image/png', $size['mime']);
    }
}
