<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Config\Database;
use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Security\CsrfProtection;
use App\Security\ImageCaptcha;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Atacuri SQL injection trimise prin cereri HTTP reale: login, căutare și parametri de rută.
 * Toate interogările folosesc prepared statements, deci datele utilizatorului nu devin niciodată cod SQL.
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class SqlInjectionTest extends TestCase
{
    private App $app;
    private string $storage;
    private PDO $pdo;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->storage = sys_get_temp_dir() . '/agrolocal-sqli-' . bin2hex(random_bytes(4));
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

    /** @param array<string, string> $body */
    private function request(string $method, string $path, array $body = []): Response
    {
        if ($method === 'POST') {
            $_SESSION[CsrfProtection::SESSION_KEY] ??= bin2hex(random_bytes(32));
            $body[CsrfProtection::FIELD] = $_SESSION[CsrfProtection::SESSION_KEY];
            $body[ImageCaptcha::FIELD] = (new ImageCaptcha(new Session()))->generate();
        }
        $uri = parse_url($path);
        parse_str($uri['query'] ?? '', $query);
        return $this->app->handle(new Request($method, $uri['path'] ?? '/', $query, $body, [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'localhost',
            'SCRIPT_NAME' => '/index.php',
        ]));
    }

    /** @return array<string, array{string}> */
    public static function payloads(): array
    {
        return [
            'tautologie' => ["' OR '1'='1"],
            'comentariu' => ["admin@agrolocal.ro'--"],
            'union' => ["' UNION SELECT id, email, password_hash FROM users--"],
            'drop' => ["x'; DROP TABLE users;--"],
        ];
    }

    #[DataProvider('payloads')]
    public function testLoginCannotBeBypassed(string $payload): void
    {
        $response = $this->request('POST', '/autentificare', ['email' => $payload, 'password' => $payload]);

        $this->assertStringStartsWith('/autentificare', (string) $response->header('Location'));
        $this->assertArrayNotHasKey('_user_id', $_SESSION);
        $this->assertSame(4, (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    #[DataProvider('payloads')]
    public function testSearchTreatsInputAsText(string $payload): void
    {
        $response = $this->request('GET', '/produse?q=' . rawurlencode($payload));

        $this->assertSame(200, $response->status);
        $this->assertStringNotContainsString('$2y$', $response->body);
        $this->assertSame(4, (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    public function testRouteParametersOnlyAcceptExpectedCharacters(): void
    {
        $this->assertSame(404, $this->request('GET', '/produs/' . rawurlencode("miere' OR '1'='1"))->status);
        $this->assertSame(404, $this->request('GET', '/produse/' . rawurlencode('1 OR 1=1') . '/editare')->status);
    }
}
