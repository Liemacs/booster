<?php

declare(strict_types=1);

namespace App\Media;

use App\Enums\MediaStatus;
use App\Jobs\GenerateMediaVariants;
use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Biblioteca de imagini a site-ului.
 *
 * store() primește un fișier încărcat (sau o cale, la importul din seeder),
 * îl verifică după conținutul real, păstrează originalul pe discul privat
 * sub un nume generat și pune în coadă generarea variantelor publice.
 * Textul alternativ este obligatoriu în limba implicită.
 */
final class MediaLibrary
{
    public function __construct(
        private readonly ImageInspector $inspector,
        private readonly ImageVariants $variants,
    ) {}

    /**
     * @param  array<string, string|null>  $alt  limbă → text alternativ
     * @param  string|null  $name  numele descriptiv al fișierelor publice (implicit: din textul alternativ)
     * @param  string  $processing  când se generează variantele: `queue` (prin coadă), `now` (pe loc)
     *                              sau `later` (rămân de generat cu `php artisan media:process`, ca la seeder)
     *
     * @throws InvalidImage
     */
    public function store(UploadedFile|string $file, array $alt, string $preset = 'photo', ?string $name = null, ?User $by = null, string $processing = 'queue'): Media
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $facts = $this->inspector->inspect((string) $path);

        if (! array_key_exists($preset, config('media.presets'))) {
            $preset = 'photo';
        }

        // Numele originalului nu se păstrează: pe disc ajunge un nume generat.
        $original = config('media.original_directory').'/'.Str::random(40).'.'.$facts['extension'];
        Storage::disk(config('media.original_disk'))->put($original, (string) file_get_contents((string) $path));

        $media = new Media([
            'alt' => $this->cleanTexts($alt),
            'preset' => $preset,
            'basename' => $this->basename($name ?? ($alt[config('site.default_locale')] ?? '')),
        ]);
        $media->forceFill([
            'original_path' => $original,
            'mime' => $facts['mime'],
            'width' => $facts['width'],
            'height' => $facts['height'],
            'size' => $facts['size'],
            'has_alpha' => $facts['has_alpha'],
            'hash' => $facts['hash'],
            'status' => MediaStatus::Pending,
            'uploaded_by' => $by?->getKey(),
        ])->save();

        match ($processing) {
            'now' => $this->process($media),
            'later' => null,
            default => GenerateMediaVariants::dispatch($media->getKey()),
        };

        return $media;
    }

    /** Generează (sau regenerează) variantele publice ale unei imagini. */
    public function process(Media $media): Media
    {
        try {
            $variants = $this->variants->generate($media);
            $media->forceFill(['variants' => $variants, 'status' => MediaStatus::Ready])->save();
        } catch (Throwable $e) {
            $media->forceFill(['status' => MediaStatus::Failed])->save();

            throw $e;
        }

        return $media;
    }

    /** Șterge imaginea cu toate fișierele ei. Întoarce false dacă este încă folosită. */
    public function delete(Media $media): bool
    {
        if ($this->usages($media) !== []) {
            return false;
        }

        Storage::disk(config('media.original_disk'))->delete($media->original_path);
        Storage::disk(config('media.public_disk'))->deleteDirectory($media->publicDirectory());
        $media->delete();

        return true;
    }

    /** Modelele care țin imagini în coloane: model → [coloanele, felul, numele afișat]. */
    private const array OWNERS = [
        CaseStudy::class => [['card_image_id', 'hero_image_id', 'photo_image_id', 'og_image_id'], 'case', 'client'],
        Service::class => [['og_image_id'], 'service', 'name'],
        Article::class => [['cover_image_id', 'og_image_id'], 'article', 'title'],
        Client::class => [['logo_image_id'], 'client', 'name'],
    ];

    /**
     * Unde este folosită o imagine: o imagine folosită nu se poate șterge.
     *
     * @return list<string> descrieri scurte („cazul Dent Wolf”), pentru afișare
     */
    public function usages(Media $media): array
    {
        $id = $media->getKey();
        $uses = [];

        foreach (self::OWNERS as $model => [$columns, $kind, $label]) {
            $model::query()->whereAny($columns, $id)->get(['id', $label])->each(function (Model $owner) use (&$uses, $kind, $label): void {
                $uses[] = __('media.usage.'.$kind, ['name' => $this->nameOf($owner, $label)]);
            });
        }

        // Paginile țin imaginile în conținutul lor (câmp → id, și în rândurile listelor).
        Page::query()->get(['id', 'title', 'content', 'og_image_id'])->each(function (Page $page) use (&$uses, $id): void {
            $found = $page->og_image_id === $id;
            $content = $page->content ?? [];
            array_walk_recursive($content, static function (mixed $value) use (&$found, $id): void {
                $found = $found || (is_int($value) && $value === $id);
            });

            if ($found) {
                $uses[] = __('media.usage.page', ['name' => $this->nameOf($page, 'title')]);
            }
        });

        return $uses;
    }

    private function nameOf(Model $owner, string $attribute): string
    {
        $value = $owner->getAttribute($attribute);

        return is_array($value) ? (string) $owner->tr($attribute, fallback: true) : (string) $value;
    }

    /** @param array<string, string|null> $texts @return array<string, string> */
    private function cleanTexts(array $texts): array
    {
        return array_filter(array_map(static fn (?string $text): string => trim((string) $text), $texts), static fn (string $text): bool => $text !== '');
    }

    /** Nume de fișier descriptiv, din textul alternativ: „dent-wolf-site”. */
    private function basename(string $name): string
    {
        $slug = Str::limit(Str::slug($name), 80, '');

        return $slug !== '' ? rtrim($slug, '-') : 'imagine';
    }
}
