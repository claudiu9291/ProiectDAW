<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Session;

/**
 * Protecție CSRF (synchronizer token): fiecare sesiune primește un token aleator de 256 de biți,
 * inclus în toate formularele POST și verificat de kernel înainte de a rula controllerul.
 */
final class CsrfProtection
{
    public const SESSION_KEY = '_csrf_token';
    public const FIELD = '_csrf';
    public const HEADER = 'X-CSRF-Token';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public function isValid(?string $submitted): bool
    {
        $expected = $this->session->get(self::SESSION_KEY);
        return is_string($expected) && is_string($submitted) && $submitted !== '' && hash_equals($expected, $submitted);
    }

    /** Token nou după autentificare (un token aflat înainte de login nu mai este valabil). */
    public function rotate(): string
    {
        $this->session->remove(self::SESSION_KEY);
        return $this->token();
    }
}
