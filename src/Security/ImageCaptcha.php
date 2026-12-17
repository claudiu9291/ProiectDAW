<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Session;

/**
 * CAPTCHA generat pe server: un cod de 5 caractere desenat distorsionat, peste zgomot, într-o imagine PNG.
 * În sesiune se păstrează doar hash-ul codului; codul este valabil 5 minute și o singură încercare.
 */
final class ImageCaptcha
{
    public const FIELD = 'captcha';
    private const SESSION_KEY = '_captcha';
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // fără 0/O și 1/I, ușor de confundat
    private const LENGTH = 5;
    private const TTL = 300;
    private const WIDTH = 180;
    private const HEIGHT = 60;

    public function __construct(private readonly Session $session)
    {
    }

    /** Generează un cod nou (îl înlocuiește pe cel vechi) și îl întoarce pentru desenare. */
    public function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $this->session->set(self::SESSION_KEY, ['hash' => $this->hash($code), 'expires' => time() + self::TTL]);
        return $code;
    }

    /** Verifică răspunsul; codul este consumat la orice încercare, corectă sau nu. */
    public function verify(?string $answer): bool
    {
        $stored = $this->session->get(self::SESSION_KEY);
        $this->session->remove(self::SESSION_KEY);

        if (!is_array($stored) || ($stored['expires'] ?? 0) < time() || !is_string($answer)) {
            return false;
        }
        $answer = strtoupper(trim($answer));
        return strlen($answer) === self::LENGTH && hash_equals((string) $stored['hash'], $this->hash($answer));
    }

    /** Desenează codul ca imagine PNG. */
    public function render(string $code): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 246, 241, 228));

        // Zgomot de fundal: puncte și linii de culori apropiate de cele ale textului.
        for ($i = 0; $i < 700; $i++) {
            $shade = random_int(120, 210);
            imagesetpixel($image, random_int(0, self::WIDTH - 1), random_int(0, self::HEIGHT - 1), (int) imagecolorallocate($image, $shade, $shade - 20, $shade - 50));
        }
        for ($i = 0; $i < 6; $i++) {
            imagesetthickness($image, random_int(1, 2));
            imageline($image, random_int(0, 40), random_int(0, self::HEIGHT), random_int(self::WIDTH - 40, self::WIDTH), random_int(0, self::HEIGHT),
                (int) imagecolorallocate($image, random_int(60, 150), random_int(80, 150), random_int(40, 100)));
        }

        // Fiecare caracter: desenat mic, mărit cu dimensiune și poziție aleatoare.
        $x = 12;
        foreach (str_split($code) as $char) {
            $glyph = imagecreatetruecolor(10, 16);
            imagefill($glyph, 0, 0, (int) imagecolorallocate($glyph, 255, 255, 255));
            imagecolortransparent($glyph, (int) imagecolorallocate($glyph, 255, 255, 255));
            imagestring($glyph, 5, 1, 0, $char, (int) imagecolorallocate($glyph, random_int(10, 60), random_int(50, 90), random_int(20, 50)));

            $w = random_int(22, 28);
            $h = random_int(34, 42);
            imagecopyresized($image, $glyph, $x, random_int(4, self::HEIGHT - $h - 2), 0, 0, $w, $h, 10, 16);
            imagedestroy($glyph);
            $x += $w + random_int(2, 6);
        }

        // Distorsiune ondulată pe orizontală.
        $wave = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($wave, 0, 0, (int) imagecolorallocate($wave, 246, 241, 228));
        $phase = random_int(0, 100) / 10;
        for ($col = 0; $col < self::WIDTH; $col++) {
            imagecopy($wave, $image, $col, (int) round(sin($col / 14 + $phase) * 3), $col, 0, 1, self::HEIGHT);
        }
        imagedestroy($image);

        ob_start();
        imagepng($wave);
        imagedestroy($wave);
        return (string) ob_get_clean();
    }

    private function hash(string $code): string
    {
        return hash('sha256', session_id() . '|' . $code);
    }
}
