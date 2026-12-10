<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\Facades\Vite;
use InvalidArgumentException;

/**
 * O imagine fixă a site-ului (config/site-images.php), cu variantele ei AVIF, WebP
 * și PNG. Adresele vin de la Vite: au hash în nume, deci se țin în cache
 * oricât.
 */
final readonly class StaticImage
{
    public const array FORMATS = ['avif', 'webp', 'png'];

    /** @param list<int> $widths */
    private function __construct(
        public string $name,
        public int $width,
        public int $height,
        public array $widths,
    ) {}

    public static function find(string $name): self
    {
        [$size, $widths] = config('site-images.'.$name) ?? throw new InvalidArgumentException("Imagine necunoscută: {$name}");

        return new self($name, $size[0], $size[1], $widths);
    }

    /** @return list<self> */
    public static function all(): array
    {
        return array_map(self::find(...), array_keys(config('site-images')));
    }

    public function srcset(string $format): string
    {
        return implode(', ', array_map(fn (int $width): string => $this->asset($format, $width).' '.$width.'w', $this->widths));
    }

    /** Rezerva pentru browserele fără AVIF și WebP: o singură lățime. */
    public function fallback(): string
    {
        return $this->asset('png', $this->widths[intdiv(count($this->widths), 2)]);
    }

    /** Varianta cea mai mare a unui format (de pildă textura galeriei, desenată cu WebGL). */
    public function largest(string $format = 'webp'): string
    {
        return $this->asset($format, $this->widths[array_key_last($this->widths)]);
    }

    private function asset(string $format, int $width): string
    {
        return Vite::asset('resources/images/'.$this->file($format, $width));
    }

    public function file(string $format, int $width): string
    {
        return $this->name.'-'.$width.'.'.$format;
    }

    /** Originalul din care se fac variantele. */
    public function source(): ?string
    {
        $files = glob(resource_path('images/originals/'.$this->name.'.{png,webp,jpg}'), GLOB_BRACE) ?: [];

        return $files[0] ?? null;
    }
}
