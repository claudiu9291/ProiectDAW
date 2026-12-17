<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Date de intrare invalide (formulare). */
class ValidationException extends AppException
{
    protected int $statusCode = 422;

    /** @param array<string, string> $errors */
    public function __construct(string $message, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getTitle(): string
    {
        return 'Date invalide';
    }
}
