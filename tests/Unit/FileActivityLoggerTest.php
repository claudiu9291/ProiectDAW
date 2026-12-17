<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Logging\FileActivityLogger;
use PHPUnit\Framework\TestCase;

final class FileActivityLoggerTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/agrolocal-log-' . bin2hex(random_bytes(4)) . '/activity.log';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        @rmdir(dirname($this->file));
    }

    public function testEachActionIsAppendedAsOneJsonLine(): void
    {
        $logger = new FileActivityLogger($this->file);
        $logger->withContext(['ip' => '10.0.0.1', 'method' => 'POST', 'url' => '/autentificare']);
        $logger->record('login_success', ['role' => 'admin']);
        $logger->record('LOGOUT');

        $lines = file($this->file, FILE_IGNORE_NEW_LINES);
        $this->assertCount(2, $lines);
        $first = json_decode($lines[0], true);
        $this->assertSame('LOGIN_SUCCESS', $first['action']);
        $this->assertSame('10.0.0.1', $first['ip']);
        $this->assertSame('vizitator', $first['user']);
        $this->assertSame(['role' => 'admin'], $first['details']);
    }

    public function testPasswordsAreNeverWritten(): void
    {
        $logger = new FileActivityLogger($this->file);
        $logger->record('LOGIN_FAILED', ['email' => 'a@b.ro', 'password' => 'Secret!2026', 'nested' => ['token' => 'abc']]);

        $content = (string) file_get_contents($this->file);
        $this->assertStringNotContainsString('Secret!2026', $content);
        $this->assertStringNotContainsString('"abc"', $content);
        $this->assertStringContainsString('a@b.ro', $content);
    }

    public function testLatestReturnsNewestFirstAndAppliesFilters(): void
    {
        $logger = new FileActivityLogger($this->file);
        $logger->withContext(['user' => 'admin@agrolocal.ro']);
        $logger->record('PRODUCT_CREATED');
        $logger->record('ACCESS_DENIED', [], 'WARNING');
        $logger->withContext(['user' => 'client@agrolocal.ro']);
        $logger->record('PRODUCT_DELETED');

        $this->assertSame(['PRODUCT_DELETED', 'ACCESS_DENIED', 'PRODUCT_CREATED'], array_column($logger->latest(10), 'action'));
        $this->assertSame(['PRODUCT_DELETED', 'PRODUCT_CREATED'], array_column($logger->latest(10, ['action' => 'product']), 'action'));
        $this->assertSame(['ACCESS_DENIED'], array_column($logger->latest(10, ['level' => 'WARNING']), 'action'));
        $this->assertSame(['PRODUCT_DELETED'], array_column($logger->latest(10, ['user' => 'client']), 'action'));
        $this->assertCount(1, $logger->latest(1));
    }

    public function testMissingFileMeansNoEntries(): void
    {
        $this->assertSame([], (new FileActivityLogger($this->file))->latest(10));
    }
}
