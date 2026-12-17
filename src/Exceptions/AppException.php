<?php
declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Clasa de bază pentru excepțiile aplicației. Fiecare subclasă își definește codul HTTP.
 */
abstract class AppException extends RuntimeException
{
    protected int $statusCode = 500;

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getTitle(): string
    {
        return 'Eroare';
    }
}
