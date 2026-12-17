<?php
declare(strict_types=1);

if (!function_exists('e')) {
    /**
     * Escaping HTML (protecție XSS) – se folosește la afișarea ORICĂREI valori în șabloane.
     */
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (!is_scalar($value) && !$value instanceof Stringable) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
