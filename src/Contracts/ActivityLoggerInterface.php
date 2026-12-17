<?php
declare(strict_types=1);

namespace App\Contracts;

interface ActivityLoggerInterface
{
    /** @param array<string, mixed> $details */
    public function record(string $action, array $details = [], string $level = 'INFO'): void;

    /** @param array<string, string> $context */
    public function withContext(array $context): void;

    /**
     * @param array{action?: string, user?: string, level?: string} $filters
     * @return list<array<string, mixed>>
     */
    public function latest(int $limit, array $filters = []): array;

    public function file(): string;
}
