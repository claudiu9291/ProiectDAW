<?php
declare(strict_types=1);

namespace App\Exceptions;

final class AuthenticationException extends AppException
{
    protected int $statusCode = 401;

    public function __construct(string $message = 'Trebuie să te autentifici pentru a continua.')
    {
        parent::__construct($message);
    }

    public function getTitle(): string
    {
        return 'Autentificare necesară';
    }
}
