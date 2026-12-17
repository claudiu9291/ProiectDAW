<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Fișierul încărcat nu respectă regulile (dimensiune, extensie, tip real sau conținut suspect). */
final class UploadRejectedException extends AppException
{
    protected int $statusCode = 422;

    public function getTitle(): string
    {
        return 'Fișier respins';
    }
}
