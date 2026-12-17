<?php
declare(strict_types=1);

namespace App\Security;

final class InputSanitizer
{
    public static function plainText(string $value): string
    {
        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        return trim($value);
    }

    public static function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::plainText($value)));
    }
}
