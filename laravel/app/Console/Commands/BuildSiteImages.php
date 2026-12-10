<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Site\StaticImage;
use Illuminate\Console\Command;

/**
 * Variantele AVIF, WebP și PNG ale imaginilor fixe (config/site-images.php), din
 * originalele lor. Se rulează pe calculatorul de lucru, după ce se schimbă
 * un original sau o lățime; fișierele rezultate intră în proiect.
 */
class BuildSiteImages extends Command
{
    protected $signature = 'site:images {--force : Refă și variantele care există}';

    protected $description = 'Generează variantele AVIF / WebP / PNG ale imaginilor fixe ale site-ului';

    public function handle(): int
    {
        foreach (StaticImage::all() as $image) {
            $source = $image->source();

            if ($source === null) {
                $this->components->error("Lipsește originalul: {$image->name}");

                return self::FAILURE;
            }

            $this->components->task($image->name, fn (): bool => $this->build($image, $source));
        }

        return self::SUCCESS;
    }

    private function build(StaticImage $image, string $source): bool
    {
        $original = imagecreatefromstring((string) file_get_contents($source));

        if ($original === false) {
            return false;
        }

        imagepalettetotruecolor($original);

        foreach ($image->widths as $width) {
            $height = max(1, (int) round($image->height * $width / $image->width));
            $resized = imagecreatetruecolor($width, $height);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $original, 0, 0, 0, 0, $width, $height, imagesx($original), imagesy($original));

            foreach (StaticImage::FORMATS as $format) {
                // Rezerva PNG, pentru browserele foarte vechi: o singură lățime, cea din mijloc.
                if ($format === 'png' && $width !== $image->widths[intdiv(count($image->widths), 2)]) {
                    continue;
                }

                $path = resource_path('images/'.$image->file($format, $width));

                if (is_file($path) && ! $this->option('force')) {
                    continue;
                }

                @mkdir(dirname($path), recursive: true);

                match ($format) {
                    'avif' => imageavif($resized, $path, 62, 4),
                    'webp' => imagewebp($resized, $path, 82),
                    default => imagepng($resized, $path, 9),
                };
            }
        }

        return true;
    }
}
