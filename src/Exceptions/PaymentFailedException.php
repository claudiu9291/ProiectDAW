<?php
declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class PaymentFailedException extends AppException
{
    protected int $statusCode = 502;

    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function getTitle(): string
    {
        return 'Plata nu a reușit';
    }
}
