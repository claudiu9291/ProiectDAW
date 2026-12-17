<?php
declare(strict_types=1);

namespace App\Exceptions;

final class NotFoundException extends AppException
{
    protected int $statusCode = 404;

    public function __construct(string $message = 'Resursa căutată nu a fost găsită.')
    {
        parent::__construct($message);
    }

    public function getTitle(): string
    {
        return 'Pagina nu a fost găsită';
    }
}
