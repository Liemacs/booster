<?php

declare(strict_types=1);

namespace App\Media;

use App\Models\Media;
use GdImage;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Generează variantele publice ale unei imagini: fiecare lățime din
 * config/media.php (până la original și la limita presetului) în AVIF,
 * WebP și un format de rezervă (PNG dacă imaginea are transparență, altfel
 * JPEG). Numele fișierelor poartă o parte din amprenta originalului, deci
 * pot fi servite cu cache „immutable”.
 *
 * Lucrează cu GD (fără pachete în plus). O variantă care există deja pe
 * disc nu se mai generează; fișierele vechi ale imaginii, care nu mai sunt
 * variante, se șterg.
 */
final class ImageVariants
{
    /**
     * @return list<array{format: string, width: int, height: int, path: string, size: int}>
     */
    public function generate(Media $media): array
    {
        // Imaginile mari cer memorie doar cât durează procesarea.
        @ini_set('memory_limit', '1024M');

        $source = $this->load($media);
        $public = Storage::disk(config('media.public_disk'));
        $tag = substr($media->hash, 0, 8);
        $variants = [];

        try {
            foreach ($this->widths($media) as $width) {
                $height = max(1, (int) round($media->height * $width / $media->width));
                $resized = null;

                foreach ($this->formats($media) as $format) {
                    $path = $media->publicDirectory().'/'.$media->basename.'-'.$width.'-'.$tag.'.'.$this->extension($format);

                    if (! $public->exists($path) || $public->size($path) === 0) {
                        $resized ??= $this->resize($source, $media, $width, $height);
                        $public->put($path, $this->encode($resized, $format));
                    }

                    $variants[] = ['format' => $format, 'width' => $width, 'height' => $height, 'path' => $path, 'size' => (int) $public->size($path)];
                }
            }
        } finally {
            unset($source, $resized);
        }

        $this->prune($media, $variants);

        return $variants;
    }

    /**
     * Șterge din dosarul imaginii fișierele care nu mai sunt variante (după o
     * schimbare a lățimilor).
     *
     * @param  list<array{path: string}>  $variants
     */
    private function prune(Media $media, array $variants): void
    {
        $public = Storage::disk(config('media.public_disk'));
        $keep = array_column($variants, 'path');

        foreach ($public->files($media->publicDirectory()) as $file) {
            if (! in_array($file, $keep, true)) {
                $public->delete($file);
            }
        }
    }

    /**
     * Lățimile de generat: treptele standard până la original (și la limita
     * presetului), plus lățimea originalului dacă este mai mică decât ultima treaptă.
     *
     * @return list<int>
     */
    public function widths(Media $media): array
    {
        $limit = min($media->width, (int) config('media.presets.'.$media->preset.'.max_width', 2560));
        $widths = array_values(array_filter(config('media.widths'), static fn (int $width): bool => $width <= $limit));

        if ($widths === [] || end($widths) < $limit) {
            $widths[] = $limit;
        }

        return $widths;
    }

    /** @return list<string> */
    public function formats(Media $media): array
    {
        return array_values(array_filter([
            function_exists('imageavif') ? 'avif' : null,
            function_exists('imagewebp') ? 'webp' : null,
            $media->fallbackFormat(),
        ]));
    }

    private function load(Media $media): GdImage
    {
        $bytes = Storage::disk(config('media.original_disk'))->get($media->original_path);
        $image = $bytes === null ? false : @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new RuntimeException("Originalul imaginii {$media->getKey()} nu poate fi citit.");
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $media->mime === 'image/jpeg' ? $this->upright($image, $bytes) : $image;
    }

    /** Fotografiile JPEG pot fi rotite doar prin EXIF: variantele se scriu drepte. */
    private function upright(GdImage $image, string $bytes): GdImage
    {
        $angle = ImageInspector::rotationFor($bytes);

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function resize(GdImage $source, Media $media, int $width, int $height): GdImage
    {
        $target = imagecreatetruecolor($width, $height);

        if ($media->has_alpha) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $target;
    }

    private function encode(GdImage $image, string $format): string
    {
        ob_start();

        $written = match ($format) {
            'avif' => imageavif($image, null, (int) config('media.quality.avif'), (int) config('media.avif_speed')),
            'webp' => imagewebp($image, null, (int) config('media.quality.webp')),
            'png' => imagepng($image, null, 9),
            default => $this->jpeg($image),
        };

        $bytes = (string) ob_get_clean();

        if (! $written || $bytes === '') {
            throw new RuntimeException("Varianta $format nu a putut fi scrisă.");
        }

        return $bytes;
    }

    private function jpeg(GdImage $image): bool
    {
        imageinterlace($image, true); // JPEG progresiv

        return imagejpeg($image, null, (int) config('media.quality.jpeg'));
    }

    private function extension(string $format): string
    {
        return $format === 'jpeg' ? 'jpg' : $format;
    }
}
