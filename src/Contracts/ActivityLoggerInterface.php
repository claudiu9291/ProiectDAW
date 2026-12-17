<?php
declare(strict_types=1);

namespace App\Contracts;

/**
 * Jurnal al acțiunilor utilizatorilor (implementat de FileActivityLogger).
 */
interface ActivityLoggerInterface
{
    /**
     * Înregistrează o acțiune.
     *
     * @param array<string, mixed> $details
     */
    public function record(string $action, array $details = [], string $level = 'INFO'): void;

    /**
     * Date despre cererea curentă (IP, metodă, URL, utilizator), adăugate la fiecare intrare.
     *
     * @param array<string, string> $context
     */
    public function withContext(array $context): void;

    /**
     * Ultimele intrări, de la cea mai nouă la cea mai veche.
     *
     * @param array{action?: string, user?: string, level?: string} $filters
     * @return list<array<string, mixed>>
     */
    public function latest(int $limit, array $filters = []): array;

    /** Calea fișierului de jurnal. */
    public function file(): string;
}
