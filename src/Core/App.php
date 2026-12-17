<?php
declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use App\Contracts\ActivityLoggerInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\ProductRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CheckoutController;
use App\Controllers\Controller;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\SeoController;
use App\Exceptions\AppException;
use App\Exceptions\AuthenticationException;
use App\Exceptions\InvalidCsrfTokenException;
use App\Exceptions\MethodNotAllowedException;
use App\Logging\FileActivityLogger;
use App\Payments\DemoCheckoutGateway;
use App\Payments\StripeCheckoutGateway;
use App\Models\Role;
use App\Repositories\PdoLookupRepository;
use App\Repositories\PdoOrderRepository;
use App\Repositories\PdoProductRepository;
use App\Repositories\PdoUserRepository;
use App\Security\AuthService;
use App\Security\CsrfProtection;
use App\Security\ImageCaptcha;
use App\Security\ImageUpload;
use App\Security\RateLimiter;
use App\Security\SecurityHeaders;
use App\Exceptions\TooManyRequestsException;
use App\Exceptions\UploadRejectedException;
use PDO;
use Throwable;

/**
 * Kernel-ul aplicației (Front Controller): limitare cereri -> sesiune -> rutare -> CSRF -> autorizare -> controller -> jurnal.
 */
final class App
{
    private Container $container;
    private Router $router;
    private string $storagePath;

    public function __construct(private readonly string $rootPath)
    {
        $this->storagePath = rtrim(Env::get('STORAGE_PATH', $rootPath . '/storage') ?? $rootPath . '/storage', '/\\');
        $this->container = new Container();
        $this->router = new Router();
        $this->registerRoutes();
    }

    public function run(): void
    {
        $this->handle(Request::fromGlobals())->send();
    }

    public function handle(Request $request): Response
    {
        $nonce = SecurityHeaders::nonce();
        $this->registerServices($request, $nonce);
        $this->logger()->withContext([
            'ip' => $request->ip(),
            'method' => $request->method,
            'url' => mb_substr($request->path, 0, 200),
        ]);

        $rateHeaders = [];
        try {
            $limiter = $this->container->get(RateLimiter::class);
            $remaining = $limiter->hit($request->ip());
            $rateHeaders = ['X-RateLimit-Limit' => (string) $limiter->limit(), 'X-RateLimit-Remaining' => (string) $remaining];

            Session::start($request->isSecure());
            $this->shareViewData($request);

            $response = $this->dispatch($request);
        } catch (Throwable $e) {
            $response = $this->handleException($e, $request);
        }

        foreach (SecurityHeaders::headers($nonce, $request->isSecure()) + $rateHeaders as $name => $value) {
            if ($response->header($name) === null) {
                $response->withHeader($name, $value);
            }
        }
        return $response;
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function router(): Router
    {
        return $this->router;
    }

    private function dispatch(Request $request): Response
    {
        $match = $this->router->match($request->method, $request->path);
        $options = $match['options'];

        if ($request->isPost()) {
            $this->rejectOversizedPost($request);
        }
        if ($request->isPost() && ($options['csrf'] ?? true) !== false) {
            $submitted = $request->body[CsrfProtection::FIELD] ?? $request->header(CsrfProtection::HEADER);
            if (!$this->container->get(CsrfProtection::class)->isValid(is_string($submitted) ? $submitted : null)) {
                throw new InvalidCsrfTokenException();
            }
        }

        /** @var AuthService $auth */
        $auth = $this->container->get(AuthService::class);
        if (!empty($options['roles'])) {
            $auth->requireRole(...$options['roles']);
        } elseif (!empty($options['auth'])) {
            $auth->requireUser();
        }

        [$class, $action] = $match['handler'];
        /** @var Controller $controller */
        $controller = new $class($this->container);
        $response = $controller->{$action}($request, ...array_values($match['params']));

        $isPage = str_starts_with((string) ($response->header('Content-Type') ?? 'text/html'), 'text/html');
        if ($request->method === 'GET' && $response->status === 200 && $isPage && Env::bool('LOG_PAGE_VIEWS', true)) {
            $this->logger()->record('PAGE_VIEW', [], 'DEBUG');
        }
        return $response;
    }

    private function handleException(Throwable $e, Request $request): Response
    {
        $view = $this->container->get(View::class);

        if ($e instanceof AuthenticationException) {
            $this->session()->flash('warning', $e->getMessage());
            $next = $request->method === 'GET' ? '?next=' . rawurlencode($request->path) : '';
            return Response::redirect($view->url('/autentificare') . $next);
        }

        if ($e instanceof InvalidCsrfTokenException) {
            $this->logger()->record('CSRF_REJECTED', [], 'WARNING');
            $back = $this->sameSiteReferer($request);
            if ($back !== null) {
                $this->session()->flash('danger', $e->getMessage());
                return Response::redirect($back, 303);
            }
        }

        if ($e instanceof UploadRejectedException) {
            $this->logger()->record('UPLOAD_REJECTED', ['reason' => $e->getMessage()], 'WARNING');
            $back = $this->sameSiteReferer($request);
            if ($back !== null) {
                $this->session()->flash('danger', $e->getMessage());
                return Response::redirect($back, 303);
            }
        }

        if ($e instanceof AppException) {
            $status = $e->getStatusCode();
            $action = match ($status) {
                429 => 'RATE_LIMITED',
                403 => 'ACCESS_DENIED',
                404 => 'NOT_FOUND',
                405 => 'METHOD_NOT_ALLOWED',
                default => 'APP_ERROR',
            };
            $this->logger()->record($action, ['status' => $status, 'message' => $e->getMessage()], $status >= 500 ? 'ERROR' : 'WARNING');

            $response = $this->renderError($e->getStatusCode(), $e->getTitle(), $e->getMessage());
            if ($e instanceof TooManyRequestsException) {
                $response->withHeader('Retry-After', (string) $e->getRetryAfter());
            }
            if ($e instanceof MethodNotAllowedException) {
                $response->withHeader('Allow', implode(', ', $e->getAllowed()));
            }
            return $response;
        }

        $this->logger()->record('SERVER_ERROR', ['type' => $e::class, 'message' => $e->getMessage()], 'ERROR');
        error_log('[AgroLocal] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $message = Env::bool('APP_DEBUG') ? $e->getMessage() : 'A apărut o eroare neașteptată. Te rugăm să încerci din nou.';
        return $this->renderError(500, 'Eroare internă', $message);
    }

    private function renderError(int $status, string $title, string $message): Response
    {
        try {
            $html = $this->container->get(View::class)->render('errors/error', [
                'title' => $title,
                'description' => $message,
                'noindex' => true,
                'status' => $status,
                'message' => $message,
            ]);
        } catch (Throwable) {
            $html = '<!DOCTYPE html><html lang="ro"><head><meta charset="UTF-8"><title>' . e($title) . '</title></head><body><h1>'
                . e($status . ' – ' . $title) . '</h1><p>' . e($message) . '</p></body></html>';
        }
        return new Response($html, $status);
    }

    /**
     * Dacă cererea depășește post_max_size, PHP golește $_POST și $_FILES (inclusiv tokenul CSRF).
     * Afișăm atunci motivul real: fișierul este prea mare.
     */
    private function rejectOversizedPost(Request $request): void
    {
        $length = (int) ($request->server['CONTENT_LENGTH'] ?? 0);
        if ($length > ImageUpload::MAX_BYTES + 1024 * 1024 && $request->body === [] && $request->files === []) {
            throw new UploadRejectedException('Fișierul depășește limita de 12 MB.');
        }
    }

    /** Pagina de unde a venit cererea, doar dacă este pe același site (fără open redirect). */
    private function sameSiteReferer(Request $request): ?string
    {
        $referer = (string) $request->header('Referer');
        $parts = parse_url($referer);
        if (!is_array($parts) || !isset($parts['host'])) {
            return null;
        }
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        return $host === $request->host() ? $referer : null;
    }

    private function logger(): ActivityLoggerInterface
    {
        return $this->container->get(ActivityLoggerInterface::class);
    }

    private function session(): Session
    {
        return $this->container->get(Session::class);
    }

    private function shareViewData(Request $request): void
    {
        $view = $this->container->get(View::class);
        $auth = $this->container->get(AuthService::class);
        $user = $auth->user();

        $view->share('currentUser', $user);
        // URL canonic: adresa publică a paginii, fără parametrii de căutare sau paginare.
        $view->share('canonical', $this->baseUrl($request) . ($request->path === '/' ? '/' : $request->path));
        $view->share('csrfToken', $this->container->get(CsrfProtection::class)->token());
        $view->share('flashes', $this->session()->pullFlashes());
        $view->share('old', $this->session()->pullOldInput());

        if ($user !== null) {
            $this->logger()->withContext(['user' => $user->email]);
        }
    }

    public function baseUrl(Request $request): string
    {
        $configured = Env::get('APP_URL');
        if ($configured !== null && filter_var($configured, FILTER_VALIDATE_URL)) {
            return rtrim($configured, '/');
        }
        return ($request->isSecure() ? 'https' : 'http') . '://' . $request->host() . Request::detectBasePath($request->server);
    }

    private function registerServices(Request $request, string $nonce): void
    {
        $c = $this->container;
        $root = $this->rootPath;
        $storage = $this->storagePath;
        $basePath = Request::detectBasePath($request->server);

        $c->instance(Request::class, $request);
        $c->instance('baseUrl', $this->baseUrl($request));
        $c->instance('paths.public', $root . '/public');
        $c->instance('paths.uploads', Env::get('UPLOADS_PATH', $root . '/public/uploads'));

        // Servicii fără stare per cerere: create o singură dată (și pot fi înlocuite în teste).
        $persistent = static function (string $id, callable $factory) use ($c): void {
            if (!$c->has($id)) {
                $c->set($id, $factory);
            }
        };
        $persistent(PDO::class, static fn (): PDO => Database::connect($root));
        $persistent(ProductRepositoryInterface::class, static fn (Container $c): PdoProductRepository => new PdoProductRepository($c->get(PDO::class)));
        $persistent(UserRepositoryInterface::class, static fn (Container $c): PdoUserRepository => new PdoUserRepository($c->get(PDO::class)));
        $persistent(OrderRepositoryInterface::class, static fn (Container $c): PdoOrderRepository => new PdoOrderRepository($c->get(PDO::class)));
        $persistent(RateLimiter::class, static fn (): RateLimiter => new RateLimiter(
            $storage . '/cache/ratelimit',
            Env::int('RATE_LIMIT_MAX', 100),
            Env::int('RATE_LIMIT_WINDOW', 60),
            Env::int('RATE_LIMIT_BLOCK', 60)
        ));
        $persistent(PaymentGatewayInterface::class, static function (): PaymentGatewayInterface {
            $key = Env::get('STRIPE_SECRET_KEY');
            return StripeCheckoutGateway::isValidKey($key) ? new StripeCheckoutGateway((string) $key) : new DemoCheckoutGateway();
        });
        $persistent(ImageUpload::class, static fn (): ImageUpload => new ImageUpload(PHP_SAPI !== 'cli'));
        $persistent(PdoLookupRepository::class, static fn (Container $c): PdoLookupRepository => new PdoLookupRepository($c->get(PDO::class)));

        // Servicii legate de cererea curentă: recreate la fiecare cerere.
        $c->set(Session::class, static fn (): Session => new Session());
        $c->set(ActivityLoggerInterface::class, static fn (): FileActivityLogger => new FileActivityLogger(
            Env::get('LOG_FILE', $storage . '/logs/activity.log') ?? $storage . '/logs/activity.log'
        ));
        $c->set(ImageCaptcha::class, static fn (Container $c): ImageCaptcha => new ImageCaptcha($c->get(Session::class)));
        $c->set(CsrfProtection::class, static fn (Container $c): CsrfProtection => new CsrfProtection($c->get(Session::class)));
        $c->set(AuthService::class, static fn (Container $c): AuthService => new AuthService($c->get(UserRepositoryInterface::class), $c->get(Session::class)));
        $baseUrl = $this->baseUrl($request);
        $c->set(View::class, static function () use ($root, $basePath, $request, $baseUrl, $nonce): View {
            $view = new View($root . '/views', $basePath, $root . '/public');
            $view->share('baseUrl', $baseUrl);
            $view->share('cspNonce', $nonce);
            $view->share('currentPath', $request->path);
            $view->share('currentUser', null);
            $view->share('flashes', []);
            $view->share('old', []);
            $view->share('title', 'AgroLocal – Piața online a fermierilor români');
            $view->share('description', 'AgroLocal conectează fermierii români cu clienții: produse bio certificate RO-ECO și produse tradiționale, direct de la fermă, cu 5% reducere pentru produsele bio.');
            $view->share('noindex', false);
            $view->share('canonical', $baseUrl . '/');
            $view->share('ogImage', 'uploads/default_honey.jpg');
            $view->share('jsonLd', []);
            $view->share('appEnv', Env::get('APP_ENV', 'production'));
            return $view;
        });
    }

    private function registerRoutes(): void
    {
        $r = $this->router;
        $sellers = ['roles' => [Role::Farmer, Role::Admin]];
        $admin = ['roles' => [Role::Admin]];

        // Pagini publice
        $r->get('/', [HomeController::class, 'index']);
        $r->get('/despre', [HomeController::class, 'about']);
        $r->get('/produse', [ProductController::class, 'index']);
        $r->get('/produs/{slug}', [ProductController::class, 'show']);

        // Autentificare
        $r->get('/autentificare', [AuthController::class, 'loginForm']);
        $r->post('/autentificare', [AuthController::class, 'login']);
        $r->get('/inregistrare', [AuthController::class, 'registerForm']);
        $r->post('/inregistrare', [AuthController::class, 'register']);
        $r->post('/deconectare', [AuthController::class, 'logout']);
        $r->get('/captcha.png', [AuthController::class, 'captchaImage']);

        // Gestionare produse (fermier / administrator)
        $r->get('/fermier/produse', [ProductController::class, 'mine'], $sellers);
        $r->get('/produse/adauga', [ProductController::class, 'create'], $sellers);
        $r->post('/produse/adauga', [ProductController::class, 'store'], $sellers);
        $r->get('/produse/{id}/editare', [ProductController::class, 'edit'], $sellers);
        $r->post('/produse/{id}/editare', [ProductController::class, 'update'], $sellers);
        $r->post('/produse/{id}/stergere', [ProductController::class, 'destroy'], $sellers);

        // Comenzi și plăți online
        $r->post('/checkout', [CheckoutController::class, 'create'], ['auth' => true]);
        $r->get('/checkout/succes', [CheckoutController::class, 'success'], ['auth' => true]);
        $r->get('/checkout/anulat', [CheckoutController::class, 'cancel'], ['auth' => true]);
        $r->post('/stripe/webhook', [CheckoutController::class, 'webhook'], ['csrf' => false]);
        $r->get('/comenzi', [OrderController::class, 'index'], ['auth' => true]);

        // Administrare
        $r->get('/admin', [AdminController::class, 'dashboard'], $admin);
        $r->post('/admin/utilizatori/{id}/rol', [AdminController::class, 'changeRole'], $admin);
        $r->get('/admin/jurnal', [AdminController::class, 'logs'], $admin);
        $r->get('/admin/jurnal/descarca', [AdminController::class, 'downloadLog'], $admin);

        // SEO
        $r->get('/robots.txt', [SeoController::class, 'robots']);
        $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    }
}
