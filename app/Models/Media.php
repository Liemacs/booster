<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * O imagine a site-ului. Originalul (`original_path`) stă pe discul privat;
 * paginile folosesc doar variantele din `variants` — AVIF, WebP și un format
 * de rezervă, la mai multe lățimi — generate de App\Media\ImageVariants.
 * Textul alternativ (`alt`) este obligatoriu, pe limbi.
 */
#[Fillable(['basename', 'alt', 'caption', 'preset'])]
class Media extends Model
{
    use HasTranslations, InvalidatesContentCache;

    protected $table = 'media';

    /** @var array<string, mixed> */
    protected $attributes = [
        'preset' => 'photo',
        'status' => 'pending',
        'has_alpha' => false,
        'caption' => null,
        'variants' => null,
        'uploaded_by' => null,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'alt' => 'array',
            'caption' => 'array',
            'variants' => 'array',
            'has_alpha' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
            'status' => MediaStatus::class,
        ];
    }

    public function translatable(): array
    {
        return ['alt', 'caption'];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isReady(): bool
    {
        return $this->status === MediaStatus::Ready && ! empty($this->variants);
    }

    /** Formatul de rezervă: PNG pentru imaginile cu transparență, altfel JPEG. */
    public function fallbackFormat(): string
    {
        return $this->has_alpha ? 'png' : 'jpeg';
    }

    /**
     * Variantele unui format, de la cea mai îngustă la cea mai lată.
     *
     * @return list<array{format: string, width: int, height: int, path: string, size: int}>
     */
    public function variantsOf(string $format): array
    {
        $variants = array_values(array_filter($this->variants ?? [], static fn (array $variant): bool => $variant['format'] === $format));
        usort($variants, static fn (array $a, array $b): int => $a['width'] <=> $b['width']);

        return $variants;
    }

    /** Atributul srcset pentru un format: "…/vin-320-ab12cd34.avif 320w, …". */
    public function srcset(string $format): string
    {
        return implode(', ', array_map(
            fn (array $variant): string => $this->url($variant['path']).' '.$variant['width'].'w',
            $this->variantsOf($format),
        ));
    }

    /** Adresa variantei de rezervă cu lățimea cea mai apropiată (în sus) de cea cerută. */
    public function fallbackUrl(int $width = 960): ?string
    {
        return $this->variantUrl($this->fallbackFormat(), $width);
    }

    /**
     * Adresa unei variante într-un format (de ex. WebP), cu lățimea cea mai apropiată în sus de cea cerută —
     * pentru locurile unde nu încape un srcset (o imagine dintr-un SVG, o mască CSS).
     */
    public function variantUrl(string $format, int $width = 960): ?string
    {
        $variants = $this->variantsOf($format);

        if ($variants === []) {
            return null;
        }

        foreach ($variants as $variant) {
            if ($variant['width'] >= $width) {
                return $this->url($variant['path']);
            }
        }

        return $this->url(end($variants)['path']);
    }

    public function url(string $path): string
    {
        return Storage::disk(config('media.public_disk'))->url($path);
    }

    /** Directorul variantelor publice ale acestei imagini. */
    public function publicDirectory(): string
    {
        return config('media.public_directory').'/'.$this->getKey();
    }
}
