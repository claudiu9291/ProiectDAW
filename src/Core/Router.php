<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;

/**
 * Router simplu: asociază (metodă HTTP, cale) => [Controller, acțiune].
 * Opțiuni per rută: 'auth' => true, 'roles' => [Role...], 'csrf' => false (doar pentru webhook-uri externe).
 */
final class Router
{
    /** @var list<array{method:string, pattern:string, regex:string, handler:array{0:class-string,1:string}, options:array<string,mixed>}> */
    private array $routes = [];

    /**
     * @param array{0:class-string,1:string} $handler
     * @param array<string, mixed> $options
     */
    public function get(string $pattern, array $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    /**
     * @param array{0:class-string,1:string} $handler
     * @param array<string, mixed> $options
     */
    public function post(string $pattern, array $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    /**
     * @param array{0:class-string,1:string} $handler
     * @param array<string, mixed> $options
     */
    public function add(string $method, string $pattern, array $handler, array $options = []): void
    {
        $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[A-Za-z0-9\-_]+)', $pattern) . '$#';
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'regex' => $regex,
            'handler' => $handler,
            'options' => $options,
        ];
    }

    /**
     * @return array{handler:array{0:class-string,1:string}, params:array<string,string>, options:array<string,mixed>}
     * @throws NotFoundException|MethodNotAllowedException
     */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method) === 'HEAD' ? 'GET' : strtoupper($method);
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return ['handler' => $route['handler'], 'params' => $params, 'options' => $route['options']];
        }

        if ($allowed !== []) {
            throw new MethodNotAllowedException(array_values(array_unique($allowed)));
        }
        throw new NotFoundException('Pagina solicitată nu există.');
    }

    /** @return list<string> */
    public function patterns(): array
    {
        return array_map(static fn (array $r): string => $r['method'] . ' ' . $r['pattern'], $this->routes);
    }
}
