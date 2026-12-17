<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Prea multe cereri de la aceeași adresă IP într-un interval scurt (HTTP 429). */
final class TooManyRequestsException extends AppException
{
    protected int $statusCode = 429;

    public function __construct(private readonly int $retryAfter)
    {
        parent::__construct("Ai trimis prea multe cereri într-un timp scurt. Încearcă din nou peste {$retryAfter} secunde.");
    }

    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }

    public function getTitle(): string
    {
        return 'Prea multe cereri';
    }
}
