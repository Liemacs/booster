<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Concerns;

use App\Admin\Fields\Field;
use App\Admin\Fields\Form;
use App\Dashboard\Editor\WithEditorImages;
use App\Dashboard\Forms\Translatable;
use App\Media\ImageInspector;
use App\Media\InvalidImage;
use App\Media\MediaLibrary;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Ce au în comun formularele din admin făcute din App\Admin\Fields:
 * starea ($state), imaginile abia alese ($uploads), validarea, rândurile
 * listelor (întrebări frecvente) și păstrarea imaginilor în biblioteca media.
 *
 * Componenta spune doar ce formular are (form()). Încărcarea fișierelor și
 * imaginile din textul formatat vin odată cu trăsătura; locul unde ajung
 * acele imagini îl hotărăște editorImageUrl() de mai jos.
 */
trait HandlesFormFields
{
    use WithEditorImages, WithFileUploads;

    /** @var array<string, mixed> valorile câmpurilor, după numele lor */
    public array $state = [];

    /** @var array<string, TemporaryUploadedFile|null> imaginile alese și încă nepăstrate */
    public array $uploads = [];

    abstract protected function form(): Form;

    /*
     * Acțiunile de mai jos primesc câmpul prin nume sau prin numărul lui de
     * ordine din formular (Form::indexOf) — așa le cheamă vizualizările.
     */

    /** Un rând nou într-o listă (întrebări frecvente, motive de contact, rândurile unei liste). */
    public function addRow(int|string $field): void
    {
        $field = $this->field($field, ['faqs', 'lines', 'list']);

        if ($field === null || ($field->type === 'list' && count($this->state[$field->name] ?? []) >= ($field->limit ?? 20))) {
            return;
        }

        $this->state[$field->name][] = match ($field->type) {
            'faqs' => ['id' => null, 'question' => Translatable::blank(), 'answer' => Translatable::blank(), 'is_published' => true],
            'list' => $field->newRow(),
            default => Translatable::blank(),
        };
    }

    public function removeRow(int|string $field, int $index): void
    {
        $field = $this->field($field, ['faqs', 'lines', 'list']);
        $name = $field?->name;

        if ($name !== null && isset($this->state[$name][$index])) {
            // Imaginile abia alese în rând pleacă odată cu el.
            foreach ($field->fields as $sub) {
                unset($this->uploads[Field::rowUpload($name, (string) ($this->state[$name][$index]['_key'] ?? ''), $sub->name)]);
            }

            unset($this->state[$name][$index]);
            $this->state[$name] = array_values($this->state[$name]);
        }
    }

    public function moveRow(int|string $field, int $index, int $by): void
    {
        $name = $this->field($field, ['faqs', 'lines', 'list'])?->name;
        $target = $index + $by;

        if ($name !== null && isset($this->state[$name][$index], $this->state[$name][$target])) {
            [$this->state[$name][$index], $this->state[$name][$target]] = [$this->state[$name][$target], $this->state[$name][$index]];
        }
    }

    /** Imaginea unui câmp este scoasă (la salvare); fișierul rămâne în biblioteca media. */
    public function removeImage(int|string $field): void
    {
        $field = $this->field($field, ['image']);

        if ($field !== null) {
            $this->uploads[$field->name] = null;
            $this->state[$field->name] = $field->default();
        }
    }

    /** Adresa de previzualizare a imaginii unui câmp: cea abia aleasă sau cea păstrată. */
    public function imagePreview(string $name): ?string
    {
        $upload = $this->uploads[$name] ?? null;

        if ($upload instanceof TemporaryUploadedFile && $upload->isPreviewable()) {
            return $upload->temporaryUrl();
        }

        return $this->state[$name]['url'] ?? null;
    }

    /** Imaginea dintr-un rând al unei liste este scoasă (la salvare); `$sub` = al câtelea câmp al rândului. */
    public function removeRowImage(int|string $field, int $index, int $sub): void
    {
        $field = $this->field($field, ['list']);
        $image = $field?->fields[$sub] ?? null;

        if ($image?->type !== 'image' || ! isset($this->state[$field->name][$index])) {
            return;
        }

        $this->uploads[Field::rowUpload($field->name, (string) $this->state[$field->name][$index]['_key'], $image->name)] = null;
        $this->state[$field->name][$index][$image->name] = $image->default();
    }

    /** Previzualizarea imaginii dintr-un rând: cea abia aleasă sau cea păstrată. */
    public function rowImagePreview(string $list, int $index, string $name): ?string
    {
        $row = $this->state[$list][$index] ?? [];
        $upload = $this->uploads[Field::rowUpload($list, (string) ($row['_key'] ?? ''), $name)] ?? null;

        if ($upload instanceof TemporaryUploadedFile && $upload->isPreviewable()) {
            return $upload->temporaryUrl();
        }

        return $row[$name]['url'] ?? null;
    }

    /**
     * Validează starea și întoarce valorile de păstrat. Imaginile abia alese
     * intră întâi în biblioteca media (verificate după conținut), iar textul
     * alternativ schimbat al celor existente este actualizat.
     *
     * @return array<string, mixed>
     */
    protected function validatedValues(): array
    {
        $form = $this->form();

        $this->validate([...$form->rules(), ...$this->rowUploadRules($form)], attributes: $form->attributes());

        foreach ($form->ofType('image') as $field) {
            $this->state[$field->name] = $this->keepImage($field, $field->name, $this->state[$field->name] ?? []);
        }

        foreach ($form->ofType('list') as $list) {
            foreach ($list->fields as $field) {
                if ($field->type !== 'image') {
                    continue;
                }

                foreach ($this->state[$list->name] ?? [] as $index => $row) {
                    $upload = Field::rowUpload($list->name, (string) $row['_key'], $field->name);
                    $this->state[$list->name][$index][$field->name] = $this->keepImage($field, $upload, $row[$field->name] ?? []);
                }
            }
        }

        return $form->values($this->state);
    }

    /**
     * Regulile imaginilor abia alese în rândurile listelor: fișierul (după tip și mărime) și textul
     * alternativ în limba principală.
     *
     * @return array<string, list<mixed>>
     */
    private function rowUploadRules(Form $form): array
    {
        $rules = [];

        foreach ($form->ofType('list') as $list) {
            foreach ($list->fields as $field) {
                if ($field->type !== 'image') {
                    continue;
                }

                foreach ($this->state[$list->name] ?? [] as $index => $row) {
                    $upload = Field::rowUpload($list->name, (string) ($row['_key'] ?? ''), $field->name);

                    if (($this->uploads[$upload] ?? null) !== null) {
                        $rules['uploads.'.$upload] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb')];
                        $rules['state.'.$list->name.'.'.$index.'.'.$field->name.'.alt.'.Translatable::primary()] = ['required', 'string', 'max:200'];
                    }
                }
            }
        }

        return $rules;
    }

    /**
     * Imaginea unui câmp, de păstrat: cea abia aleasă intră în biblioteca media; la cea existentă se
     * actualizează doar textul alternativ, dacă s-a schimbat. Întoarce noua valoare din formular.
     *
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    private function keepImage(Field $field, string $upload, array $value): array
    {
        $file = $this->uploads[$upload] ?? null;
        $alt = $value['alt'] ?? [];

        if ($file instanceof TemporaryUploadedFile) {
            try {
                $media = app(MediaLibrary::class)->store($file, $alt, $field->preset, by: auth()->user());
            } catch (InvalidImage $e) {
                throw ValidationException::withMessages(['uploads.'.$upload => $e->getMessage()]);
            }

            $this->uploads[$upload] = null;

            return $field->hydrate($media);
        }

        $id = $value['id'] ?? null;

        if ($id !== null && $alt !== ($value['stored_alt'] ?? null)) {
            Media::query()->find($id)?->update(['alt' => array_filter(array_map('trim', $alt))]);
            $value['stored_alt'] = $alt;
        }

        return $value;
    }

    /**
     * Imaginile puse în textul formatat: verificate după conținut, micșorate
     * și rescrise ca WebP sub un nume generat, pe discul public.
     */
    protected function editorImageUrl(TemporaryUploadedFile $image): string
    {
        try {
            $facts = app(ImageInspector::class)->inspect($image->getRealPath());
        } catch (InvalidImage $e) {
            throw ValidationException::withMessages(['editorImage' => $e->getMessage()]);
        }

        $source = imagecreatefromstring((string) file_get_contents($image->getRealPath()));
        $width = min($facts['width'], 1600);
        $scaled = imagescale($source, $width);
        imagesavealpha($scaled, true);

        ob_start();
        imagewebp($scaled, null, (int) config('media.quality.webp'));
        $path = config('media.public_directory').'/editor/'.Str::random(40).'.webp';
        Storage::disk(config('media.public_disk'))->put($path, (string) ob_get_clean());

        return Storage::disk(config('media.public_disk'))->url($path);
    }

    protected function editorImageMaxSize(): int
    {
        return (int) config('media.max_upload_kb');
    }

    /**
     * Câmpul cerut de browser (după nume sau după numărul de ordine), doar dacă este de unul din tipurile așteptate.
     *
     * @param  list<string>  $types
     */
    private function field(int|string $field, array $types): ?Field
    {
        foreach ($this->form()->fields() as $index => $candidate) {
            if (($candidate->name === $field || $index === $field) && in_array($candidate->type, $types, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
