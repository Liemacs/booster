<?php

declare(strict_types=1);

namespace App\Admin\Accounts;

use Closure;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Fotografiile conturilor. Ce se încarcă nu se păstrează niciodată așa cum
 * a venit: imaginea este decodată cu GD (deci chiar este o imagine),
 * tăiată pătrat din centru, adusă la 256×256 și scrisă din nou ca WebP,
 * pe discul `public`, în `avatars/`, sub un nume generat. Numele și
 * conținutul fișierului primit nu ajung pe disc.
 */
final class AvatarStore
{
    public const int SIZE = 256;

    public const int MAX_KILOBYTES = 1024;

    /** Latura cea mai mare acceptată: o imagine mică pe disc poate fi uriașă în memorie. */
    public const int MAX_SIDE = 6000;

    private const string DIRECTORY = 'avatars';

    private const int QUALITY = 82;

    /**
     * Regulile de validare ale unei fotografii încărcate: conținut real de
     * imagine (nu extensia), fără SVG, cel mult 1 MB, și să poată fi decodată.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:'.self::MAX_KILOBYTES,
            Rule::dimensions()->maxWidth(self::MAX_SIDE)->maxHeight(self::MAX_SIDE),
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof UploadedFile || self::decode($value) === null) {
                    $fail(__('validation.image'));
                }
            },
        ];
    }

    /** Păstrează fotografia (recodată) și întoarce calea ei pe discul `public`. */
    public function store(UploadedFile $file): string
    {
        $source = self::decode($file) ?? throw new RuntimeException('The uploaded file is not an image GD can read.');

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $avatar = imagecreatetruecolor(self::SIZE, self::SIZE);
        // Transparența (PNG, WebP) rămâne transparență, nu devine negru.
        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);
        imagefill($avatar, 0, 0, (int) imagecolorallocatealpha($avatar, 0, 0, 0, 127));

        imagecopyresampled(
            $avatar, $source,
            0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        ob_start();
        $written = imagewebp($avatar, null, self::QUALITY);
        $bytes = (string) ob_get_clean();

        if (! $written || $bytes === '') {
            throw new RuntimeException('The avatar could not be encoded as WebP.');
        }

        // Numele este generat: cel al fișierului primit nu se folosește nicăieri.
        $path = self::DIRECTORY.'/'.Str::lower(Str::random(40)).'.webp';

        if (! $this->disk()->put($path, $bytes)) {
            throw new RuntimeException('The avatar could not be written to the public disk.');
        }

        return $path;
    }

    /** Șterge o fotografie păstrată de aici (nimic altceva de pe disc). */
    public function delete(?string $path): void
    {
        if ($path !== null && preg_match('#^'.self::DIRECTORY.'/[a-z0-9]{40}\.webp$#', $path) === 1) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }

    /** Imaginea decodată din conținutul fișierului, îndreptată după EXIF; null dacă nu este o imagine. */
    private static function decode(UploadedFile $file): ?GdImage
    {
        $path = $file->getRealPath();
        $size = $path !== false ? @getimagesize($path) : false;

        // Tipul și dimensiunile se citesc din antet înainte de decodare (care ține toți pixelii în memorie).
        if ($size === false
            || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] < 1 || $size[1] < 1 || $size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));

        if (! $image instanceof GdImage) {
            return null;
        }

        return $size[2] === IMAGETYPE_JPEG ? self::upright($image, $path) : $image;
    }

    /** Fotografiile de pe telefon își țin rotirea în EXIF; recodarea o pierde, deci se aplică aici. */
    private static function upright(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) instanceof GdImage) {
            $image = $rotated;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
