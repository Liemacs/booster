<?php

declare(strict_types=1);

namespace App\Media;

use finfo;

/**
 * Ce este, de fapt, un fișier încărcat: tipul după conținut (nu după
 * extensie sau după ce spune browserul), dimensiunile și dacă are
 * transparență. Refuză tot ce nu este JPEG, PNG sau WebP citibil.
 */
final class ImageInspector
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @return array{mime: string, extension: string, width: int, height: int, size: int, has_alpha: bool, hash: string}
     *
     * @throws InvalidImage
     */
    public function inspect(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw InvalidImage::unreadable();
        }

        $size = (int) filesize($path);
        $maxKb = (int) config('media.max_upload_kb');

        if ($size > $maxKb * 1024) {
            throw InvalidImage::tooLarge($maxKb);
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! in_array($mime, config('media.allowed_mimes'), true) || ! isset(self::EXTENSIONS[$mime])) {
            throw InvalidImage::type($mime);
        }

        // Antetul imaginii trebuie să spună același tip și dimensiuni reale.
        $info = @getimagesize($path);

        if ($info === false || ($info['mime'] ?? null) !== $mime || $info[0] < 1 || $info[1] < 1) {
            throw InvalidImage::unreadable();
        }

        if ((int) config('media.max_pixels') < $info[0] * $info[1]) {
            throw InvalidImage::tooManyPixels();
        }

        // O fotografie rotită doar prin EXIF se afișează cu lățimea și înălțimea schimbate între ele.
        $sideways = $mime === 'image/jpeg' && abs(self::rotationFor((string) file_get_contents($path))) === 90;

        return [
            'mime' => $mime,
            'extension' => self::EXTENSIONS[$mime],
            'width' => (int) $info[$sideways ? 1 : 0],
            'height' => (int) $info[$sideways ? 0 : 1],
            'size' => $size,
            'has_alpha' => $this->hasAlpha($path, $mime),
            'hash' => (string) sha1_file($path),
        ];
    }

    /**
     * Cu câte grade (în sens invers acelor de ceas, ca la imagerotate) trebuie
     * rotit un JPEG ca să stea drept, după orientarea din EXIF. 0 = stă drept.
     */
    public static function rotationFor(string $jpegBytes): int
    {
        if (! function_exists('exif_read_data')) {
            return 0;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($jpegBytes));

        return match ((int) (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
    }

    private function hasAlpha(string $path, string $mime): bool
    {
        $head = (string) file_get_contents($path, length: 4096);

        return match ($mime) {
            // PNG: tipul de culoare 4 sau 6 are canal alfa; paleta poate avea transparență (tRNS).
            'image/png' => in_array(ord($head[25] ?? "\0"), [4, 6], true) || str_contains($head, 'tRNS'),
            // WebP: VP8X cu bitul de alfa, sau VP8L (fără pierderi) cu alfa declarat.
            'image/webp' => (substr($head, 12, 4) === 'VP8X' && (ord($head[20] ?? "\0") & 0x10) !== 0)
                || (substr($head, 12, 4) === 'VP8L' && (ord($head[24] ?? "\0") & 0x10) !== 0),
            default => false,
        };
    }
}
