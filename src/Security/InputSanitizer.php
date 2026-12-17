<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Curățarea textului primit de la utilizatori, înainte de a fi salvat (prima linie de apărare XSS).
 * A doua linie de apărare este escaping-ul la afișare (funcția e()), iar a treia, Content-Security-Policy.
 */
final class InputSanitizer
{
    /**
     * Text simplu: fără tag-uri HTML/PHP, fără caractere de control (în afară de rând nou și tab).
     */
    public static function plainText(string $value): string
    {
        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        return trim($value);
    }

    /** Text pe un singur rând: în plus, spațiile multiple și rândurile noi devin un singur spațiu. */
    public static function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::plainText($value)));
    }
}
