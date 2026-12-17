<?php
declare(strict_types=1);

namespace App\Exceptions;

final class InvalidCsrfTokenException extends AppException
{
    protected int $statusCode = 419;

    public function __construct(string $message = 'Formularul a expirat sau cererea nu provine de pe site. Reîncarcă pagina și încearcă din nou.')
    {
        parent::__construct($message);
    }

    public function getTitle(): string
    {
        return 'Cerere respinsă';
    }
}
