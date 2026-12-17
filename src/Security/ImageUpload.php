<?php
declare(strict_types=1);

namespace App\Security;

use App\Exceptions\UploadRejectedException;

/**
 * Încărcarea securizată a fotografiilor de produs.
 *
 * 1. Dimensiune: maximum 12 MB (verificat și de PHP, Apache și JavaScript).
 * 2. Extensii aprobate: doar .jpg, .jpeg, .png, o singură extensie (poza.php.jpg este respinsă).
 * 3. Tipul real al fișierului (citit din conținut cu finfo) trebuie să corespundă extensiei.
 * 4. Anti-steganografie: se resping fișierele care ascund alt conținut (cod PHP/JS, arhive,
 *    executabile, date lipite după sfârșitul imaginii), apoi imaginea este redesenată cu GD și
 *    salvată ca JPEG nou. Recompresia elimină metadatele (EXIF, comentarii) și distruge datele
 *    ascunse în biții cei mai puțin semnificativi ai pixelilor.
 * 5. Numele salvat este aleator; numele trimis de utilizator nu este folosit niciodată.
 */
final class ImageUpload
{
    public const MAX_BYTES = 12 * 1024 * 1024;
    public const EXTENSIONS = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    private const MAX_PIXELS = 40_000_000;
    private const JPEG_QUALITY = 85;

    /**
     * Semnături care nu au ce căuta într-o fotografie. Sunt destul de lungi încât să nu apară
     * întâmplător în datele comprimate ale unei poze reale.
     */
    private const TEXT_SIGNATURES = ['<?php' => 'cod PHP', '<script' => 'cod JavaScript', '<html' => 'cod HTML'];
    private const BINARY_SIGNATURES = [
        "PK\x03\x04\x14\x00" => 'o arhivă ZIP', "PK\x03\x04\x0A\x00" => 'o arhivă ZIP',
        "Rar!\x1A\x07" => 'o arhivă RAR', "7z\xBC\xAF\x27\x1C" => 'o arhivă 7z',
        '%PDF-1.' => 'un document PDF', "\x7FELF\x02\x01" => 'un executabil Linux', "\x7FELF\x01\x01" => 'un executabil Linux',
        'This program cannot be run in DOS mode' => 'un executabil Windows',
    ];

    /** @param bool $requireHttpUpload false doar în teste (fișierele nu vin printr-o cerere HTTP reală). */
    public function __construct(private readonly bool $requireHttpUpload = true)
    {
    }

    /**
     * Verifică fișierul din $_FILES și îl salvează curățat în $directory. Întoarce numele noului fișier.
     *
     * @param array{name?:string, tmp_name?:string, error?:int, size?:int} $file
     */
    public function store(array $file, string $directory): string
    {
        $path = $this->validate($file);

        $image = $this->decode($path, $this->detectMime($path));
        $name = bin2hex(random_bytes(16)) . '.jpg';
        $target = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new UploadRejectedException('Imaginea nu a putut fi salvată.');
        }
        $saved = imagejpeg($image, $target, self::JPEG_QUALITY);
        imagedestroy($image);
        if (!$saved) {
            throw new UploadRejectedException('Imaginea nu a putut fi salvată.');
        }
        return $name;
    }

    /**
     * @param array{name?:string, tmp_name?:string, error?:int, size?:int} $file
     * @return string calea fișierului temporar, verificat
     */
    public function validate(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new UploadRejectedException('Fișierul depășește limita de 12 MB.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new UploadRejectedException('Fișierul nu a fost încărcat corect. Încearcă din nou.');
        }

        $path = (string) ($file['tmp_name'] ?? '');
        if ($path === '' || !is_file($path) || ($this->requireHttpUpload && !is_uploaded_file($path))) {
            throw new UploadRejectedException('Fișierul încărcat nu este valid.');
        }

        $size = (int) filesize($path);
        if ($size === 0) {
            throw new UploadRejectedException('Fișierul este gol.');
        }
        if ($size > self::MAX_BYTES) {
            throw new UploadRejectedException('Fișierul depășește limita de 12 MB.');
        }

        $extension = $this->extension((string) ($file['name'] ?? ''));
        $mime = $this->detectMime($path);
        if ($mime !== self::EXTENSIONS[$extension]) {
            throw new UploadRejectedException('Conținutul fișierului nu corespunde extensiei .' . $extension . '.');
        }

        $this->rejectHiddenContent((string) file_get_contents($path), $mime);
        return $path;
    }

    private function extension(string $originalName): string
    {
        $base = basename(str_replace('\\', '/', $originalName));
        $parts = explode('.', strtolower($base));
        if (count($parts) !== 2 || $parts[0] === '') {
            throw new UploadRejectedException('Numele fișierului trebuie să aibă o singură extensie: .jpg, .jpeg sau .png.');
        }
        if (!isset(self::EXTENSIONS[$parts[1]])) {
            throw new UploadRejectedException('Sunt acceptate doar imagini .jpg, .jpeg și .png.');
        }
        return $parts[1];
    }

    private function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return (string) $finfo->file($path);
    }

    private function rejectHiddenContent(string $bytes, string $mime): void
    {
        $lower = strtolower($bytes);
        foreach (self::TEXT_SIGNATURES as $signature => $label) {
            if (str_contains($lower, $signature)) {
                throw new UploadRejectedException("Imaginea conține ascuns {$label} și a fost respinsă.");
            }
        }
        foreach (self::BINARY_SIGNATURES as $signature => $label) {
            if (str_contains($bytes, $signature)) {
                throw new UploadRejectedException("Imaginea conține ascuns {$label} și a fost respinsă.");
            }
        }

        $end = $mime === 'image/png' ? $this->pngEnd($bytes) : $this->jpegEnd($bytes);
        if ($end === null) {
            throw new UploadRejectedException('Imaginea este deteriorată sau incompletă.');
        }
        if (strlen(rtrim(substr($bytes, $end), "\0")) > 0) {
            throw new UploadRejectedException('Imaginea are date ascunse după sfârșitul ei și a fost respinsă.');
        }
    }

    /** Poziția de după marcajul de sfârșit JPEG (FF D9). */
    private function jpegEnd(string $bytes): ?int
    {
        $pos = strrpos($bytes, "\xFF\xD9");
        return $pos === false ? null : $pos + 2;
    }

    /** Poziția de după blocul IEND al unui PNG (lungime + tip + CRC). */
    private function pngEnd(string $bytes): ?int
    {
        $pos = strpos($bytes, 'IEND');
        return $pos === false ? null : $pos + 8;
    }

    private function decode(string $path, string $mime): \GdImage
    {
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new UploadRejectedException('Fișierul nu este o imagine validă.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new UploadRejectedException('Imaginea are o rezoluție prea mare.');
        }

        $source = $mime === 'image/png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if (!$source instanceof \GdImage) {
            throw new UploadRejectedException('Fișierul nu este o imagine validă.');
        }

        // Redesenăm pixelii pe o pânză nouă (fundal alb pentru zonele transparente ale PNG-urilor).
        $width = imagesx($source);
        $height = imagesy($source);
        $clean = imagecreatetruecolor($width, $height);
        imagefill($clean, 0, 0, (int) imagecolorallocate($clean, 255, 255, 255));
        imagecopy($clean, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);
        return $clean;
    }
}
