<?php
declare(strict_types=1);

namespace App\Exceptions;

final class AuthorizationException extends AppException
{
    protected int $statusCode = 403;

    public function __construct(string $message = 'Nu ai drepturi pentru această acțiune.')
    {
        parent::__construct($message);
    }

    public function getTitle(): string
    {
        return 'Acces interzis';
    }
}
