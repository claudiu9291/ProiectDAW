<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('TRUST_PROXY');
    }

    private function request(array $server): Request
    {
        return new Request('GET', '/', [], [], [], $server);
    }

    public function testForwardedForIsIgnoredByDefault(): void
    {
        $request = $this->request(['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7']);
        $this->assertSame('10.0.0.5', $request->ip());
    }

    public function testClientIpIsTakenFromTrustedProxy(): void
    {
        putenv('TRUST_PROXY=true');
        $request = $this->request(['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 10.0.0.5']);
        $this->assertSame('203.0.113.7', $request->ip());
    }

    public function testInvalidForwardedValueFallsBackToRemoteAddr(): void
    {
        putenv('TRUST_PROXY=true');
        $request = $this->request(['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '<script>']);
        $this->assertSame('10.0.0.5', $request->ip());
    }
}
