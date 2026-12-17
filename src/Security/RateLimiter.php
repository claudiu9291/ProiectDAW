<?php
declare(strict_types=1);

namespace App\Security;

use App\Exceptions\TooManyRequestsException;
use Closure;

/**
 * Limitarea cererilor per adresă IP, cu fereastră glisantă: maximum 100 de cereri în 60 de secunde.
 * Cererea 101 din fereastră blochează adresa pentru 60 de secunde (HTTP 429 + Retry-After).
 * Starea fiecărei adrese este un fișier JSON mic, citit și scris sub lock exclusiv.
 */
final class RateLimiter
{
    private Closure $clock;

    public function __construct(
        private readonly string $directory,
        private readonly int $maxRequests = 100,
        private readonly int $windowSeconds = 60,
        private readonly int $blockSeconds = 60,
        ?Closure $clock = null
    ) {
        $this->clock = $clock ?? static fn (): float => microtime(true);
    }

    /**
     * Înregistrează o cerere de la $ip. Întoarce câte cereri mai sunt permise în fereastra curentă.
     *
     * @throws TooManyRequestsException dacă limita a fost depășită
     */
    public function hit(string $ip): int
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            return $this->maxRequests; // fără director de stare nu blocăm utilizatorii legitimi
        }

        $handle = fopen($this->directory . '/' . hash('sha256', $ip) . '.json', 'c+');
        if ($handle === false) {
            return $this->maxRequests;
        }

        try {
            flock($handle, LOCK_EX);
            $state = json_decode((string) stream_get_contents($handle), true);
            $hits = is_array($state['hits'] ?? null) ? $state['hits'] : [];
            $blockedUntil = (float) ($state['blocked_until'] ?? 0);
            $now = ($this->clock)();

            if ($blockedUntil > $now) {
                throw new TooManyRequestsException((int) ceil($blockedUntil - $now));
            }

            $hits = array_values(array_filter($hits, fn ($t): bool => is_numeric($t) && $t > $now - $this->windowSeconds));
            $hits[] = $now;

            if (count($hits) > $this->maxRequests) {
                $this->write($handle, ['hits' => [], 'blocked_until' => $now + $this->blockSeconds]);
                throw new TooManyRequestsException($this->blockSeconds);
            }

            $this->write($handle, ['hits' => $hits, 'blocked_until' => 0]);
            return $this->maxRequests - count($hits);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function limit(): int
    {
        return $this->maxRequests;
    }

    /** @param resource $handle */
    private function write($handle, array $state): void
    {
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, (string) json_encode($state));
        fflush($handle);
    }
}
