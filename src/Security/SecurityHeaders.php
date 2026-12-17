<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Antetele HTTP de securitate trimise la fiecare răspuns (nota A la Security Headers):
 * Content-Security-Policy cu nonce per cerere (fără 'unsafe-inline'), HSTS, X-Frame-Options,
 * X-Content-Type-Options, Referrer-Policy, Permissions-Policy și izolarea originii (COOP/CORP).
 */
final class SecurityHeaders
{
    /** Surse externe permise: Bootstrap și Bootstrap Icons (jsDelivr), fonturile Google, Stripe Checkout. */
    private const CDN = 'https://cdn.jsdelivr.net';
    private const FONT_CSS = 'https://fonts.googleapis.com';
    private const FONT_FILES = 'https://fonts.gstatic.com';
    private const CHECKOUT = 'https://checkout.stripe.com';

    /** Un nonce nou, aleator, pentru fiecare răspuns. */
    public static function nonce(): string
    {
        return base64_encode(random_bytes(18));
    }

    /** @return array<string, string> */
    public static function headers(string $nonce, bool $https): array
    {
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' " . self::CDN,
            "style-src 'self' " . self::CDN . ' ' . self::FONT_CSS,
            "font-src 'self' " . self::CDN . ' ' . self::FONT_FILES,
            "img-src 'self' data:",
            "connect-src 'self'",
            "form-action 'self' " . self::CHECKOUT,
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ];
        if ($https) {
            $csp[] = 'upgrade-insecure-requests';
        }

        return [
            'Content-Security-Policy' => implode('; ', $csp),
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), usb=(), payment=(self "https://checkout.stripe.com")',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];
    }
}
