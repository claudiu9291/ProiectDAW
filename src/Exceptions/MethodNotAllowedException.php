<?php
declare(strict_types=1);

namespace App\Exceptions;

final class MethodNotAllowedException extends AppException
{
    protected int $statusCode = 405;

    /** @param list<string> $allowed */
    public function __construct(private readonly array $allowed = [])
    {
        parent::__construct('Metoda HTTP nu este permisă pentru această adresă.');
    }

    /** @return list<string> */
    public function getAllowed(): array
    {
        return $this->allowed;
    }

    public function getTitle(): string
    {
        return 'Metodă nepermisă';
    }
}
