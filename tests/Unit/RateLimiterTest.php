<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\TooManyRequestsException;
use App\Security\RateLimiter;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    private string $dir;
    private float $now = 1_000_000.0;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/agrolocal-rl-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    private function limiter(): RateLimiter
    {
        return new RateLimiter($this->dir, 100, 60, 60, fn (): float => $this->now);
    }

    private function hits(RateLimiter $limiter, int $count, string $ip = '10.0.0.1'): void
    {
        for ($i = 0; $i < $count; $i++) {
            $limiter->hit($ip);
            $this->now += 0.1;
        }
    }

    public function testOneHundredRequestsPerMinuteAreAllowed(): void
    {
        $limiter = $this->limiter();
        $this->hits($limiter, 99);
        $this->assertSame(0, $limiter->hit('10.0.0.1'));
    }

    public function testRequestOneHundredAndOneIsBlocked(): void
    {
        $limiter = $this->limiter();
        $this->hits($limiter, 100);

        $this->expectException(TooManyRequestsException::class);
        $limiter->hit('10.0.0.1');
    }

    public function testBlockLastsSixtySecondsThenResets(): void
    {
        $limiter = $this->limiter();
        $this->hits($limiter, 100);
        try {
            $limiter->hit('10.0.0.1');
        } catch (TooManyRequestsException $e) {
            $this->assertSame(60, $e->getRetryAfter());
        }

        $this->now += 30;
        try {
            $limiter->hit('10.0.0.1');
            $this->fail('Adresa trebuia să fie încă blocată.');
        } catch (TooManyRequestsException $e) {
            $this->assertSame(30, $e->getRetryAfter());
        }

        $this->now += 31;
        $this->assertSame(99, $limiter->hit('10.0.0.1'));
    }

    public function testSlowClientsAreNeverBlocked(): void
    {
        $limiter = $this->limiter();
        for ($i = 0; $i < 300; $i++) {
            $limiter->hit('10.0.0.1');
            $this->now += 1.0; // 60 de cereri pe minut
        }
        $this->assertGreaterThan(0, $limiter->hit('10.0.0.1'));
    }

    public function testEachAddressHasItsOwnCounter(): void
    {
        $limiter = $this->limiter();
        $this->hits($limiter, 100, '10.0.0.1');
        $this->assertSame(99, $limiter->hit('10.0.0.2'));
    }
}
