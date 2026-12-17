<?php
declare(strict_types=1);

namespace App\Exceptions;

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
