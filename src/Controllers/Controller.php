<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ActivityLoggerInterface;
use App\Core\Container;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Security\AuthService;

/**
 * Controller de bază (moștenit de toate controllerele): acces la view, sesiune, autentificare și jurnal.
 */
abstract class Controller
{
    protected View $view;
    protected Session $session;
    protected AuthService $auth;
    protected ActivityLoggerInterface $logger;

    public function __construct(protected readonly Container $container)
    {
        $this->view = $container->get(View::class);
        $this->session = $container->get(Session::class);
        $this->auth = $container->get(AuthService::class);
        $this->logger = $container->get(ActivityLoggerInterface::class);
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return new Response($this->view->render($template, $data), $status);
    }

    protected function redirect(string $path, int $status = 303): Response
    {
        return Response::redirect($this->view->url($path), $status);
    }

    protected function flash(string $type, string $message): void
    {
        $this->session->flash($type, $message);
    }

    protected function user(): ?User
    {
        return $this->auth->user();
    }

    /** @param array<string, mixed> $details */
    protected function log(string $action, array $details = [], string $level = 'INFO'): void
    {
        $this->logger->record($action, $details, $level);
    }

    protected function absoluteUrl(string $path): string
    {
        return rtrim((string) $this->container->get('baseUrl'), '/') . '/' . ltrim($path, '/');
    }

    /** Redirecționare doar către căi interne (previne open redirect). */
    protected function safeNext(Request $request, string $fallback = '/'): string
    {
        $next = $request->string('next');
        return preg_match('#^/(?!/)[A-Za-z0-9/_\-]*$#', $next) ? $next : $fallback;
    }

    protected function backWithInput(Request $request, string $path, string $message): Response
    {
        $this->session->setOldInput($request->body);
        $this->flash('danger', $message);
        return $this->redirect($path);
    }
}
