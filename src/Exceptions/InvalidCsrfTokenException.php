<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Cererea POST nu conține tokenul CSRF al sesiunii (formular expirat sau cerere falsificată). */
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
