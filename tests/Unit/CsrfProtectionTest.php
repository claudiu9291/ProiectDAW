<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Session;
use App\Security\CsrfProtection;
use PHPUnit\Framework\TestCase;

final class CsrfProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsRandomAndStableWithinSession(): void
    {
        $csrf = new CsrfProtection(new Session());
        $token = $csrf->token();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, $csrf->token());
    }

    public function testOnlyTheSessionTokenIsAccepted(): void
    {
        $csrf = new CsrfProtection(new Session());
        $token = $csrf->token();

        $this->assertTrue($csrf->isValid($token));
        $this->assertFalse($csrf->isValid(null));
        $this->assertFalse($csrf->isValid(''));
        $this->assertFalse($csrf->isValid(strrev($token)));
    }

    public function testNothingIsValidBeforeATokenExists(): void
    {
        $this->assertFalse((new CsrfProtection(new Session()))->isValid(str_repeat('0', 64)));
    }

    public function testRotateInvalidatesTheOldToken(): void
    {
        $csrf = new CsrfProtection(new Session());
        $old = $csrf->token();
        $new = $csrf->rotate();

        $this->assertNotSame($old, $new);
        $this->assertFalse($csrf->isValid($old));
        $this->assertTrue($csrf->isValid($new));
    }
}
