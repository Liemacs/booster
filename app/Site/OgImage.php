<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Media;
use App\Support\ContentCache;
use App\Support\Settings;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Imaginea de distribuire a unei pagini (Open Graph, 1200 × 630).
 *
 * Dacă pagina are o fotografie (cea aleasă pentru distribuire sau cea
 * principală), se decupează din ea. Altfel se desenează un carton în
 * stilul site-ului: logoul, titlul paginii și linia aurie. Imaginea se
 * face o singură dată, la prima cerere, și se păstrează pe discul public.
 */
final class OgImage
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    /** Se schimbă când se schimbă desenul, ca imaginile vechi să fie refăcute. */
    private const string VERSION = 'v1';

    /** @return array{url: string, width: int, height: int, alt: string}|null */
    public static function for(Meta $meta): ?array
    {
        $photo = self::usable($meta->image) ? $meta->image : null;
        $key = $photo
            ? 'photo|'.$photo->getKey().'|'.$photo->hash
            : 'card|'.$meta->title.'|'.parse_url(url('/'), PHP_URL_HOST);
        $path = 'og/'.sha1(self::VERSION.'|'.$key).'.jpg';

        $url = ContentCache::remember('og.'.$path, static function () use ($path, $photo, $meta): ?string {
            $disk = Storage::disk(config('media.public_disk'));

            if (! $disk->exists($path)) {
                try {
                    $image = ($photo ? self::fromPhoto($photo) : null) ?? self::card($meta->title);
                    ob_start();
                    imagejpeg($image, null, 84);
                    $disk->put($path, (string) ob_get_clean());
                } catch (Throwable $e) {
                    report($e);

                    return null;
                }
            }

            return $disk->url($path);
        });

        return $url === null ? null : [
            'url' => $url,
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'alt' => ($photo?->tr('alt', fallback: true)) ?: $meta->title,
        ];
    }

    /** O fotografie din care se poate decupa: opacă și destul de lată (logo-urile nu se potrivesc). */
    private static function usable(?Media $media): bool
    {
        return $media !== null && $media->isReady() && ! $media->has_alpha && $media->width >= 800 && $media->width >= $media->height;
    }

    private static function fromPhoto(Media $media): ?GdImage
    {
        $variants = $media->variantsOf($media->fallbackFormat());
        $source = null;

        // Cea mai mică variantă care acoperă 1200 px; altfel cea mai mare.
        foreach ($variants as $variant) {
            $source = $variant;

            if ($variant['width'] >= self::WIDTH) {
                break;
            }
        }

        $disk = Storage::disk(config('media.public_disk'));

        if ($source === null || ! $disk->exists($source['path'])) {
            return null;
        }

        $photo = @imagecreatefromstring((string) $disk->get($source['path']));

        if ($photo === false) {
            return null;
        }

        // Decupaj centrat, la proporția 1200 : 630.
        $width = imagesx($photo);
        $height = imagesy($photo);
        $ratio = self::WIDTH / self::HEIGHT;
        $cropWidth = min($width, (int) round($height * $ratio));
        $cropHeight = min($height, (int) round($width / $ratio));

        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($canvas, $photo, 0, 0, intdiv($width - $cropWidth, 2), intdiv($height - $cropHeight, 2), self::WIDTH, self::HEIGHT, $cropWidth, $cropHeight);

        return $canvas;
    }

    /** Cartonul desenat: fundalul portocaliu, logoul, titlul și o linie crem. */
    private static function card(string $title): GdImage
    {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $ink = imagecolorallocate($canvas, 0xFF, 0x7F, 0x02);
        $paper = imagecolorallocate($canvas, 0xFF, 0xFF, 0xFF);
        $accent = imagecolorallocate($canvas, 0xFF, 0xFC, 0xD9);
        $muted = imagecolorallocate($canvas, 0xFF, 0xFC, 0xD9);

        imagefill($canvas, 0, 0, $ink);

        $logo = imagecreatefrompng(resource_path('images/og/logo-white.png'));
        $logoWidth = 200;
        $logoHeight = (int) round($logoWidth * imagesy($logo) / imagesx($logo));
        imagecopyresampled($canvas, $logo, intdiv(self::WIDTH - $logoWidth, 2), 72, 0, 0, $logoWidth, $logoHeight, imagesx($logo), imagesy($logo));

        $font = resource_path('fonts/og/Poppins-SemiBold.ttf');

        // Numele firmei este deja în logo: din titlu rămâne doar ce spune pagina.
        $brand = (string) Settings::get('company.name', config('app.name'));
        $title = trim(preg_replace('/\s*[—–-]\s*'.preg_quote($brand, '/').'\s*$/u', '', $title) ?? $title) ?: $brand;

        // Titlul: cât mai mare, pe cel mult trei rânduri.
        foreach ([68, 60, 52, 46, 40] as $size) {
            $lines = self::wrap($title, $font, $size, self::WIDTH - 200);

            if (count($lines) <= 3) {
                break;
            }
        }

        $lines = array_slice($lines, 0, 3);
        $lineHeight = (int) round($size * 1.18);
        $top = 72 + $logoHeight + intdiv(self::HEIGHT - 72 - $logoHeight - 90 - count($lines) * $lineHeight, 2);

        foreach ($lines as $index => $line) {
            $box = imagettfbbox($size, 0, $font, $line);
            $x = intdiv(self::WIDTH - ($box[2] - $box[0]), 2) - $box[0];
            imagettftext($canvas, $size, 0, $x, $top + ($index + 1) * $lineHeight - (int) round($size * 0.25), $paper, $font, $line);
        }

        imagefilledrectangle($canvas, intdiv(self::WIDTH, 2) - 60, $top + count($lines) * $lineHeight + 18, intdiv(self::WIDTH, 2) + 60, $top + count($lines) * $lineHeight + 19, $accent);

        if (filled($host = parse_url(url('/'), PHP_URL_HOST))) {
            $box = imagettfbbox(22, 0, $font, $host);
            imagettftext($canvas, 22, 0, intdiv(self::WIDTH - ($box[2] - $box[0]), 2), self::HEIGHT - 52, $muted, $font, $host);
        }

        return $canvas;
    }

    /**
     * Împarte textul pe rânduri care încap în lățimea dată.
     *
     * @return list<string>
     */
    private static function wrap(string $text, string $font, int $size, int $width): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, $font, $candidate);

            if ($width < $box[2] - $box[0] && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }
}
