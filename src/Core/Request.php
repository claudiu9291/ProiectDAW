<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Încapsulează cererea HTTP (în loc de acces direct la superglobale în controllere).
 */
final class Request
{
    private ?string $rawBody;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $body = [],
        public readonly array $files = [],
        public readonly array $server = [],
        ?string $rawBody = null
    ) {
        $this->rawBody = $rawBody;
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $basePath = self::detectBasePath($_SERVER);

        if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
            $uriPath = substr($uriPath, strlen($basePath));
        }

        return new self($method, self::normalizePath($uriPath), $_GET, $_POST, $_FILES, $_SERVER);
    }

    public static function normalizePath(string $path): string
    {
        $path = '/' . trim(rawurldecode($path), '/');
        return $path === '/index.php' ? '/' : $path;
    }

    /**
     * Calculează prefixul URL când aplicația rulează într-un subdirector
     * (ex: găzduire partajată unde public/ nu este DocumentRoot).
     *
     * @param array<string, mixed> $server
     */
    public static function detectBasePath(array $server): string
    {
        $script = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));
        $dir = str_replace('\\', '/', dirname($script));
        $dir = (string) preg_replace('#/public$#', '', $dir);
        return ($dir === '/' || $dir === '.' || $dir === '') ? '' : rtrim($dir, '/');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->input($key);
        return is_numeric($value) ? (int) $value : $default;
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? null;
        return is_string($value) ? $value : null;
    }

    public function ip(): string
    {
        // În spatele unui proxy de încredere (ex. Render), IP-ul clientului este primul din X-Forwarded-For.
        // Opțiunea este activată explicit (TRUST_PROXY=true), altfel antetul ar putea fi falsificat.
        if (Env::bool('TRUST_PROXY')) {
            $first = trim(explode(',', (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
            if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                return $first;
            }
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function isSecure(): bool
    {
        $https = strtolower((string) ($this->server['HTTPS'] ?? ''));
        $forwarded = strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? ''));
        return ($https !== '' && $https !== 'off') || $forwarded === 'https';
    }

    public function host(): string
    {
        $host = (string) ($this->server['HTTP_HOST'] ?? 'localhost');
        // Acceptăm doar caractere valide pentru host (protecție Host header injection)
        return preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host) ? $host : 'localhost';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function rawBody(): string
    {
        if ($this->rawBody === null) {
            $this->rawBody = (string) file_get_contents('php://input');
        }
        return $this->rawBody;
    }
}
