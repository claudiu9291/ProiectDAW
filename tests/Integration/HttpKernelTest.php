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
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Teste "end-to-end" ale aplicației: cereri HTTP simulate trec prin kernel (rutare, autentificare, roluri).
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class HttpKernelTest extends TestCase
{
    private string $storage;
    private App $app;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->storage = sys_get_temp_dir() . '/agrolocal-app-' . bin2hex(random_bytes(4));
        mkdir($this->storage . '/uploads', 0777, true);
        putenv('UPLOADS_PATH=' . $this->storage . '/uploads');
        putenv('LOG_PAGE_VIEWS=false');
        putenv('STORAGE_PATH=' . $this->storage);

        require_once dirname(__DIR__, 2) . '/bootstrap.php';
        $this->app = new App(dirname(__DIR__, 2));
        $this->app->container()->instance(PDO::class, Database::fromDsn('sqlite::memory:', null, null, dirname(__DIR__, 2) . '/database/schema.sqlite.sql'));
    }

    protected function tearDown(): void
    {
        putenv('STORAGE_PATH');
        putenv('UPLOADS_PATH');
        putenv('LOG_PAGE_VIEWS');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->storage, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->storage);
    }

    /** @param array<string, mixed> $body */
    private function request(string $method, string $path, array $body = [], string $ip = '127.0.0.1', bool $withCsrf = true, array $server = [], array $files = []): Response
    {
        if ($method === 'POST' && $withCsrf) {
            $_SESSION[CsrfProtection::SESSION_KEY] ??= bin2hex(random_bytes(32));
            $body[CsrfProtection::FIELD] ??= $_SESSION[CsrfProtection::SESSION_KEY];
            if (in_array($path, ['/autentificare', '/inregistrare'], true) && !array_key_exists(ImageCaptcha::FIELD, $body)) {
                $body[ImageCaptcha::FIELD] = (new ImageCaptcha(new Session()))->generate();
            }
        }
        $uri = parse_url($path);
        parse_str($uri['query'] ?? '', $query);
        return $this->app->handle(new Request($method, $uri['path'] ?? '/', $query, $body, $files, [
            'REMOTE_ADDR' => $ip,
            'HTTP_HOST' => 'localhost',
            'SCRIPT_NAME' => '/index.php',
        ] + $server));
    }

    public function testHomePageRendersCarousel(): void
    {
        $response = $this->request('GET', '/');

        $this->assertSame(200, $response->status);
        $this->assertStringContainsString('id="caruselPrincipal"', $response->body);
        $this->assertStringContainsString('<meta name="description"', $response->body);
    }

    public function testPublicPagesHaveSeoTags(): void
    {
        $home = $this->request('GET', '/')->body;
        $this->assertStringContainsString('<html lang="ro">', $home);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $home);
        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/">', $home);
        $this->assertStringContainsString('<meta property="og:title"', $home);
        $this->assertStringContainsString('"@type":"WebSite"', $home);
        $this->assertSame(1, substr_count($home, '<h1'));

        $product = $this->request('GET', '/produs/miere-bio-de-salcam')->body;
        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/produs/miere-bio-de-salcam">', $product);
        $this->assertStringContainsString('"@type":"Product"', $product);
        $this->assertStringContainsString('"priceCurrency":"RON"', $product);

        $category = $this->request('GET', '/produse?categorie=legume&pagina=1')->body;
        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/produse?categorie=legume">', $category);
    }

    public function testPrivatePagesAndSearchResultsAreNotIndexed(): void
    {
        $this->assertStringContainsString('noindex', $this->request('GET', '/autentificare')->body);
        $this->assertStringContainsString('noindex', $this->request('GET', '/produse?q=miere')->body);
    }

    public function testRobotsAndSitemap(): void
    {
        $robots = $this->request('GET', '/robots.txt');
        $this->assertStringStartsWith('text/plain', (string) $robots->header('Content-Type'));
        $this->assertStringContainsString('Disallow: /admin', $robots->body);
        $this->assertStringContainsString('Sitemap: http://localhost/sitemap.xml', $robots->body);

        $sitemap = $this->request('GET', '/sitemap.xml');
        $xml = simplexml_load_string($sitemap->body);
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('<loc>http://localhost/produs/miere-bio-de-salcam</loc>', $sitemap->body);
        $this->assertStringNotContainsString('/admin', $sitemap->body);
    }

    public function testJsonLdCannotBreakOutOfItsScriptTag(): void
    {
        $_SESSION['_user_id'] = 2;
        $this->request('POST', '/produse/adauga', [
            'name' => 'Miere </script><script>alert(1)</script>', 'category_id' => '1', 'unit' => 'buc',
            'base_price' => '10', 'stock' => '1', 'eco_certificate' => '', 'description' => '',
        ]);
        $page = $this->request('GET', '/produse')->body;
        $this->assertStringNotContainsString('<script>alert(1)', $page);
    }

    public function testAboutPageContainsTables(): void
    {
        $response = $this->request('GET', '/despre');

        $this->assertSame(200, $response->status);
        $this->assertStringContainsString('<table', $response->body);
    }

    public function testUnknownPageReturns404(): void
    {
        $this->assertSame(404, $this->request('GET', '/pagina-inexistenta')->status);
    }

    public function testGuestIsRedirectedToLoginForProtectedPages(): void
    {
        $response = $this->request('GET', '/admin');
        $this->assertSame(302, $response->status);
        $this->assertStringStartsWith('/autentificare', (string) $response->header('Location'));
    }

    public function testAdminCanLogInAndIsSentToDashboard(): void
    {
        $response = $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'Admin!2026']);

        $this->assertSame(303, $response->status);
        $this->assertSame('/admin', $response->header('Location'));
        $this->assertSame(1, $_SESSION['_user_id'] ?? null);
    }

    public function testWrongPasswordIsRejected(): void
    {
        $response = $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'gresit']);

        $this->assertSame(303, $response->status);
        $this->assertStringStartsWith('/autentificare', (string) $response->header('Location'));
        $this->assertArrayNotHasKey('_user_id', $_SESSION);
    }

    public function testCustomerCannotAccessAdminPanel(): void
    {
        $_SESSION['_user_id'] = 3; // Maria Popa – client
        $this->assertSame(403, $this->request('GET', '/admin')->status);
    }

    public function testCustomerCannotAddProducts(): void
    {
        $_SESSION['_user_id'] = 3;
        $this->assertSame(403, $this->request('GET', '/produse/adauga')->status);
    }

    public function testFarmerCanPublishProduct(): void
    {
        $_SESSION['_user_id'] = 2; // fermier
        $response = $this->request('POST', '/produse/adauga', [
            'name' => 'Dulceață de caise',
            'category_id' => '1',
            'unit' => 'buc',
            'base_price' => '18.50',
            'stock' => '10',
            'eco_certificate' => '',
            'description' => 'Făcută în casă.',
        ]);

        $this->assertSame(303, $response->status);
        $this->assertSame('/produs/dulceata-de-caise', $response->header('Location'));
        $this->assertSame(200, $this->request('GET', '/produs/dulceata-de-caise')->status);
    }

    private function logContents(): string
    {
        $file = $this->storage . '/logs/activity.log';
        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    public function testLoginsAreWrittenToTheLogWithoutPasswords(): void
    {
        $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'parola-gresita']);
        $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'Admin!2026']);

        $log = $this->logContents();
        $this->assertStringContainsString('"action":"LOGIN_FAILED"', $log);
        $this->assertStringContainsString('"action":"LOGIN_SUCCESS"', $log);
        $this->assertStringContainsString('"user":"admin@agrolocal.ro"', $log);
        $this->assertStringNotContainsString('parola-gresita', $log);
        $this->assertStringNotContainsString('Admin!2026', $log);
    }

    public function testDeniedAccessIsLogged(): void
    {
        $_SESSION['_user_id'] = 3;
        $this->request('GET', '/admin');

        $this->assertStringContainsString('"action":"ACCESS_DENIED"', $this->logContents());
    }

    public function testAdminCanReadAndDownloadTheLog(): void
    {
        $_SESSION['_user_id'] = 1;
        $this->request('GET', '/pagina-inexistenta');

        $page = $this->request('GET', '/admin/jurnal');
        $this->assertSame(200, $page->status);
        $this->assertStringContainsString('NOT_FOUND', $page->body);

        $download = $this->request('GET', '/admin/jurnal/descarca');
        $this->assertSame(200, $download->status);
        $this->assertStringContainsString('attachment;', (string) $download->header('Content-Disposition'));
        $this->assertStringContainsString('"action":"NOT_FOUND"', $download->body);
    }

    public function testCustomerCannotReadTheLog(): void
    {
        $_SESSION['_user_id'] = 3;
        $this->assertSame(403, $this->request('GET', '/admin/jurnal')->status);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $response = $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'Admin!2026'], withCsrf: false);

        $this->assertSame(419, $response->status);
        $this->assertArrayNotHasKey('_user_id', $_SESSION);
        $this->assertStringContainsString('"action":"CSRF_REJECTED"', $this->logContents());
    }

    public function testPostWithForeignCsrfTokenIsRejected(): void
    {
        $_SESSION[CsrfProtection::SESSION_KEY] = str_repeat('a', 64);
        $_SESSION['_user_id'] = 2;
        $response = $this->request('POST', '/produse/1/stergere', [CsrfProtection::FIELD => str_repeat('b', 64)]);

        $this->assertSame(419, $response->status);
        $this->assertSame(200, $this->request('GET', '/produs/miere-bio-de-salcam')->status);
    }

    public function testRejectedFormGoesBackToSameSitePageOnly(): void
    {
        $back = $this->request('POST', '/autentificare', [], withCsrf: false, server: ['HTTP_REFERER' => 'http://localhost/autentificare']);
        $this->assertSame(303, $back->status);
        $this->assertSame('http://localhost/autentificare', $back->header('Location'));

        $foreign = $this->request('POST', '/autentificare', [], withCsrf: false, server: ['HTTP_REFERER' => 'https://evil.example/form']);
        $this->assertSame(419, $foreign->status);
    }

    public function testFormsContainTheSessionToken(): void
    {
        $page = $this->request('GET', '/autentificare');
        $this->assertStringContainsString('name="_csrf" value="' . $_SESSION[CsrfProtection::SESSION_KEY] . '"', $page->body);
    }

    public function testLoginRotatesTheCsrfToken(): void
    {
        $this->request('GET', '/autentificare');
        $before = $_SESSION[CsrfProtection::SESSION_KEY];
        $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'Admin!2026']);

        $this->assertNotSame($before, $_SESSION[CsrfProtection::SESSION_KEY]);
    }

    public function testSearchTermIsEscapedInThePage(): void
    {
        $page = $this->request('GET', '/produse?q=' . rawurlencode('"><script>alert(1)</script>'));

        $this->assertSame(200, $page->status);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $page->body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $page->body);
    }

    /** @return array{name:string, tmp_name:string, error:int, size:int} */
    private function uploadedFile(string $name, string $append = ''): array
    {
        $img = imagecreatetruecolor(20, 20);
        $path = tempnam($this->storage, 'up');
        imagejpeg($img, $path);
        imagedestroy($img);
        file_put_contents($path, $append, FILE_APPEND);
        return ['name' => $name, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($path)];
    }

    /** @return array<string, string> */
    private function productForm(string $name): array
    {
        return ['name' => $name, 'category_id' => '1', 'unit' => 'buc', 'base_price' => '20', 'stock' => '5', 'eco_certificate' => '', 'description' => ''];
    }

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('gd')]
    public function testFarmerCanUploadAProductPhoto(): void
    {
        $_SESSION['_user_id'] = 2;
        $response = $this->request('POST', '/produse/adauga', $this->productForm('Miere de tei'), files: ['image' => $this->uploadedFile('tei.jpg')]);

        $this->assertSame('/produs/miere-de-tei', $response->header('Location'));
        $saved = glob($this->storage . '/uploads/*.jpg');
        $this->assertCount(1, $saved);
        $this->assertStringContainsString('uploads/' . basename($saved[0]), $this->request('GET', '/produs/miere-de-tei')->body);
    }

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('gd')]
    public function testDisguisedScriptIsRejectedAndLogged(): void
    {
        $_SESSION['_user_id'] = 2;
        $response = $this->request('POST', '/produse/adauga', $this->productForm('Miere de tei'), files: ['image' => $this->uploadedFile('poza.php.jpg')]);

        $this->assertSame('/produse/adauga', $response->header('Location'));
        $this->assertSame([], glob($this->storage . '/uploads/*.jpg'));
        $this->assertSame(404, $this->request('GET', '/produs/miere-de-tei')->status);
        $this->assertStringContainsString('"action":"UPLOAD_REJECTED"', $this->logContents());
    }

    public function testOversizedRequestExplainsTheTwelveMegabyteLimit(): void
    {
        $_SESSION['_user_id'] = 2;
        $response = $this->request('POST', '/produse/adauga', withCsrf: false, server: ['CONTENT_LENGTH' => (string) (20 * 1024 * 1024)]);

        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('12 MB', $response->body);
    }

    public function testRequestOneHundredAndOneIsBlockedForOneMinute(): void
    {
        for ($i = 1; $i <= 100; $i++) {
            $this->assertSame(200, $this->request('GET', '/despre', [], '198.51.100.7')->status, "Cererea {$i}");
        }

        $blocked = $this->request('GET', '/despre', [], '198.51.100.7');
        $this->assertSame(429, $blocked->status);
        $this->assertSame('60', $blocked->header('Retry-After'));
        $this->assertStringContainsString('"action":"RATE_LIMITED"', $this->logContents());

        // Alte adrese IP nu sunt afectate.
        $this->assertSame(200, $this->request('GET', '/despre', [], '198.51.100.8')->status);
    }

    public function testResponsesShowTheRemainingRequests(): void
    {
        $response = $this->request('GET', '/despre', [], '198.51.100.9');
        $this->assertSame('100', $response->header('X-RateLimit-Limit'));
        $this->assertSame('99', $response->header('X-RateLimit-Remaining'));
    }

    public function testLoginWithWrongCaptchaIsRefused(): void
    {
        (new ImageCaptcha(new Session()))->generate();
        $response = $this->request('POST', '/autentificare', ['email' => 'admin@agrolocal.ro', 'password' => 'Admin!2026', 'captcha' => 'XXXXX']);

        $this->assertStringStartsWith('/autentificare', (string) $response->header('Location'));
        $this->assertArrayNotHasKey('_user_id', $_SESSION);
        $this->assertStringContainsString('"action":"CAPTCHA_FAILED"', $this->logContents());
    }

    public function testRegistrationWithoutCaptchaIsRefused(): void
    {
        $response = $this->request('POST', '/inregistrare', [
            'name' => 'Ion Pop', 'email' => 'ion@example.ro', 'password' => 'Parola123', 'password_confirmation' => 'Parola123', 'role' => 'customer',
            'captcha' => '',
        ]);

        $this->assertSame('/inregistrare', $response->header('Location'));
        $this->assertArrayNotHasKey('_user_id', $_SESSION);
    }

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('gd')]
    public function testCaptchaImageIsAnUncachedPng(): void
    {
        $response = $this->request('GET', '/captcha.png');

        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertStringStartsWith("\x89PNG", $response->body);
        $this->assertStringContainsString('no-store', (string) $response->header('Cache-Control'));
        $this->assertArrayHasKey('_captcha', $_SESSION);
    }

    public function testLoginAndRegistrationPagesShowTheCaptcha(): void
    {
        $this->assertStringContainsString('name="captcha"', $this->request('GET', '/autentificare')->body);
        $this->assertStringContainsString('name="captcha"', $this->request('GET', '/inregistrare')->body);
    }

    public function testSecurityHeadersAreSentOnEveryResponse(): void
    {
        foreach (['/', '/despre', '/pagina-inexistenta'] as $path) {
            $response = $this->request('GET', $path);
            $csp = (string) $response->header('Content-Security-Policy');

            $this->assertStringContainsString("default-src 'self'", $csp, $path);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp, $path);
            $this->assertStringNotContainsString('unsafe-inline', $csp, $path);
            $this->assertSame('max-age=31536000; includeSubDomains', $response->header('Strict-Transport-Security'));
            $this->assertSame('DENY', $response->header('X-Frame-Options'));
            $this->assertSame('nosniff', $response->header('X-Content-Type-Options'));
            $this->assertSame('strict-origin-when-cross-origin', $response->header('Referrer-Policy'));
            $this->assertNotNull($response->header('Permissions-Policy'));
        }
    }

    public function testScriptsCarryThePerRequestNonce(): void
    {
        $response = $this->request('GET', '/');
        preg_match("/'nonce-([^']+)'/", (string) $response->header('Content-Security-Policy'), $m);

        $this->assertNotEmpty($m[1] ?? '');
        $this->assertStringContainsString('nonce="' . $m[1] . '"', $response->body);
        preg_match("/'nonce-([^']+)'/", (string) $this->request('GET', '/')->header('Content-Security-Policy'), $again);
        $this->assertNotSame($m[1], $again[1]);
    }
}
