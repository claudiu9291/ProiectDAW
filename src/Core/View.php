<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Stratul "View" din MVC: randează șabloane PHP din /views, cu escaping implicit prin e().
 */
final class View
{
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(
        private readonly string $viewsPath,
        private readonly string $basePath = '',
        private readonly string $publicPath = ''
    ) {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function shared(string $key, mixed $default = null): mixed
    {
        return $this->shared[$key] ?? $default;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = $this->renderPartial($template, $data);
        if ($layout === null) {
            return $content;
        }
        return $this->renderPartial($layout, array_merge($data, ['content' => $content]));
    }

    /** @param array<string, mixed> $data */
    public function renderPartial(string $template, array $data = []): string
    {
        if (!preg_match('#^[a-z0-9_\-/]+$#', $template)) {
            throw new RuntimeException('Nume de șablon invalid.');
        }
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Șablonul '{$template}' nu există.");
        }

        $__vars = array_merge($this->shared, $data);
        $__file = $file;

        ob_start();
        try {
            (function () use ($__file, $__vars): void {
                extract($__vars, EXTR_SKIP);
                include $__file;
            })->call($this);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public function e(mixed $value): string
    {
        return e($value);
    }

    public function url(string $path = '/'): string
    {
        return $this->basePath . '/' . ltrim($path, '/');
    }

    public function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = $this->publicPath . '/assets/' . $path;
        $version = ($this->publicPath !== '' && is_file($file)) ? '?v=' . filemtime($file) : '';
        return $this->url('assets/' . $path) . $version;
    }

    /** JSON sigur pentru <script type="application/ld+json">: caracterele < > & ' " sunt codificate. */
    public function json(mixed $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    /** Câmpul ascuns cu tokenul CSRF, inclus în fiecare formular POST. */
    public function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e((string) ($this->shared['csrfToken'] ?? '')) . '">';
    }

    public function money(float $value): string
    {
        return number_format($value, 2, ',', '.') . ' RON';
    }

    public function isActive(string $path): bool
    {
        $current = (string) ($this->shared['currentPath'] ?? '/');
        return $path === '/' ? $current === '/' : str_starts_with($current, $path);
    }
}
