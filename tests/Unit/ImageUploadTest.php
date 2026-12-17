<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\UploadRejectedException;
use App\Security\ImageUpload;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

#[RequiresPhpExtension('gd')]
#[RequiresPhpExtension('fileinfo')]
final class ImageUploadTest extends TestCase
{
    private string $dir;
    private ImageUpload $upload;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/agrolocal-upload-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/in', 0777, true);
        $this->upload = new ImageUpload(false);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,in/}*', GLOB_BRACE) ?: [] as $file) {
            is_file($file) && unlink($file);
        }
        @rmdir($this->dir . '/in');
        @rmdir($this->dir);
    }

    private function image(string $type, string $name, string $append = ''): array
    {
        $img = imagecreatetruecolor(40, 30);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 200, 120, 40));
        $path = $this->dir . '/in/' . bin2hex(random_bytes(4));
        $type === 'png' ? imagepng($img, $path) : imagejpeg($img, $path);
        imagedestroy($img);
        if ($append !== '') {
            file_put_contents($path, $append, FILE_APPEND);
        }
        return ['name' => $name, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    private function assertRejected(array $file, string $messagePart): void
    {
        try {
            $this->upload->store($file, $this->dir);
            $this->fail('Fișierul trebuia respins.');
        } catch (UploadRejectedException $e) {
            $this->assertStringContainsString($messagePart, $e->getMessage());
        }
        $this->assertSame([], glob($this->dir . '/*.jpg'));
    }

    public function testValidJpegAndPngAreSavedAsNewJpegWithRandomName(): void
    {
        foreach ([['jpg', 'poza.JPG'], ['jpg', 'poza.jpeg'], ['png', 'logo.png']] as [$type, $name]) {
            $saved = $this->upload->store($this->image($type, $name), $this->dir);

            $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.jpg$/', $saved);
            $this->assertSame('image/jpeg', mime_content_type($this->dir . '/' . $saved));
        }
    }

    public function testFilesOverTwelveMegabytesAreRejected(): void
    {
        $file = $this->image('jpg', 'mare.jpg', str_repeat("\0", ImageUpload::MAX_BYTES));
        $this->assertRejected($file, '12 MB');

        $this->assertRejected(['name' => 'x.jpg', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE], '12 MB');
        $this->assertRejected(['name' => 'x.jpg', 'tmp_name' => '', 'error' => UPLOAD_ERR_FORM_SIZE], '12 MB');
    }

    public function testOnlyApprovedExtensionsAreAccepted(): void
    {
        $this->assertRejected($this->image('jpg', 'poza.gif'), 'Sunt acceptate doar');
        $this->assertRejected($this->image('jpg', 'shell.php'), 'Sunt acceptate doar');
        $this->assertRejected($this->image('jpg', 'shell.php.jpg'), 'o singură extensie');
        $this->assertRejected($this->image('jpg', 'fara-extensie'), 'o singură extensie');
    }

    public function testExtensionMustMatchRealContent(): void
    {
        $this->assertRejected($this->image('png', 'poza.jpg'), 'nu corespunde');

        $path = $this->dir . '/in/script';
        file_put_contents($path, '<?php system($_GET["c"]); ?>');
        $this->assertRejected(['name' => 'poza.jpg', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK], 'nu corespunde');
    }

    public function testHiddenCodeInsideImageIsRejected(): void
    {
        $this->assertRejected($this->image('jpg', 'poza.jpg', '<?php echo "ascuns"; ?>'), 'cod PHP');
        $this->assertRejected($this->image('png', 'poza.png', '<script>alert(1)</script>'), 'cod JavaScript');
    }

    public function testArchiveAppendedAfterImageIsRejected(): void
    {
        $zip = "PK\x03\x04\x14\x00\x00\x00\x08\x00" . str_repeat('A', 30);
        $this->assertRejected($this->image('jpg', 'poza.jpg', $zip), 'arhivă ZIP');
    }

    public function testAnyDataAfterTheEndOfTheImageIsRejected(): void
    {
        $this->assertRejected($this->image('jpg', 'poza.jpg', 'mesaj secret ascuns'), 'după sfârșitul');
        $this->assertRejected($this->image('png', 'poza.png', 'mesaj secret ascuns'), 'după sfârșitul');
    }

    public function testMetadataIsRemovedByReEncoding(): void
    {
        // Un comentariu JPEG (marcaj FF FE) inserat după antet – metadatele dispar la salvare.
        $file = $this->image('jpg', 'poza.jpg');
        $bytes = (string) file_get_contents($file['tmp_name']);
        $comment = 'Autor: date personale';
        $bytes = substr($bytes, 0, 2) . "\xFF\xFE" . pack('n', strlen($comment) + 2) . $comment . substr($bytes, 2);
        file_put_contents($file['tmp_name'], $bytes);

        $saved = $this->upload->store($file, $this->dir);
        $this->assertStringNotContainsString($comment, (string) file_get_contents($this->dir . '/' . $saved));
    }

    public function testLeastSignificantBitsAreNotPreserved(): void
    {
        // Mesaj ascuns în bitul cel mai puțin semnificativ al canalului roșu (steganografie LSB într-un PNG).
        $img = imagecreatetruecolor(64, 64);
        $bits = '';
        for ($i = 0; $i < 64 * 64; $i++) {
            $bit = random_int(0, 1);
            $bits .= $bit;
            imagesetpixel($img, $i % 64, intdiv($i, 64), (int) imagecolorallocate($img, 120 | $bit, 80, 40));
        }
        $path = $this->dir . '/in/lsb';
        imagepng($img, $path);
        imagedestroy($img);

        $saved = $this->upload->store(['name' => 'lsb.png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK], $this->dir);
        $out = imagecreatefromjpeg($this->dir . '/' . $saved);
        $recovered = '';
        for ($i = 0; $i < 64 * 64; $i++) {
            $recovered .= (imagecolorat($out, $i % 64, intdiv($i, 64)) >> 16) & 1;
        }
        imagedestroy($out);

        similar_text($bits, $recovered, $percent);
        $this->assertLessThan(75.0, $percent, 'Mesajul ascuns nu trebuie să supraviețuiască recompresiei.');
    }
}
