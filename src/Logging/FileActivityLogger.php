<?php
declare(strict_types=1);

namespace App\Logging;

use App\Contracts\ActivityLoggerInterface;

/**
 * Scrie fiecare acțiune ca o linie JSON în storage/logs/activity.log.
 * Fișierul poate fi consultat din /admin/jurnal sau descărcat.
 */
final class FileActivityLogger implements ActivityLoggerInterface
{
    public const LEVELS = ['DEBUG', 'INFO', 'WARNING', 'ERROR'];

    /** Chei ale căror valori nu ajung niciodată în jurnal. */
    private const SECRET_KEYS = ['password', 'password_confirmation', 'parola', 'token'];

    /** @var array<string, string> */
    private array $context = [];

    public function __construct(private readonly string $path)
    {
    }

    public function withContext(array $context): void
    {
        $this->context = array_merge($this->context, $context);
    }

    public function record(string $action, array $details = [], string $level = 'INFO'): void
    {
        $level = strtoupper($level);
        if (!in_array($level, self::LEVELS, true)) {
            $level = 'INFO';
        }

        $entry = [
            'time' => date('c'),
            'level' => $level,
            'action' => strtoupper($action),
            'user' => $this->context['user'] ?? 'vizitator',
            'ip' => $this->context['ip'] ?? '-',
            'method' => $this->context['method'] ?? '-',
            'url' => $this->context['url'] ?? '-',
            'details' => $this->hideSecrets($details),
        ];

        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('[AgroLocal] Nu pot crea directorul de jurnal: ' . $dir);
            return;
        }

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false || @file_put_contents($this->path, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('[AgroLocal] Nu pot scrie în jurnal: ' . $this->path);
        }
    }

    public function latest(int $limit, array $filters = []): array
    {
        if (!is_file($this->path)) {
            return [];
        }
        $lines = file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        $result = [];
        for ($i = count($lines) - 1; $i >= 0 && count($result) < $limit; $i--) {
            $entry = json_decode($lines[$i], true);
            if (is_array($entry) && $this->matches($entry, $filters)) {
                $result[] = $entry;
            }
        }
        return $result;
    }

    public function file(): string
    {
        return $this->path;
    }

    /** @param array<string, mixed> $entry */
    private function matches(array $entry, array $filters): bool
    {
        $action = trim((string) ($filters['action'] ?? ''));
        $user = trim((string) ($filters['user'] ?? ''));
        $level = (string) ($filters['level'] ?? '');

        if ($action !== '' && stripos((string) ($entry['action'] ?? ''), $action) === false) {
            return false;
        }
        if ($user !== '' && stripos((string) ($entry['user'] ?? ''), $user) === false) {
            return false;
        }
        return $level === '' || ($entry['level'] ?? '') === $level;
    }

    /**
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    private function hideSecrets(array $details): array
    {
        foreach ($details as $key => $value) {
            if (in_array(strtolower((string) $key), self::SECRET_KEYS, true)) {
                $details[$key] = '***';
            } elseif (is_array($value)) {
                $details[$key] = $this->hideSecrets($value);
            }
        }
        return $details;
    }
}
