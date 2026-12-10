<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Media\InvalidImage;
use App\Media\MediaLibrary;
use App\Models\Media;
use App\Site\VisualEdit;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Ce se schimbă direct pe pagină (resources/js/site/visual-edit.js): un text, o alegere cu imagini
 * (pictogramă, memoji, logo) sau o imagine. Calea vine din pagină, deci nu este de încredere: modelul
 * trebuie să fie unul dintre cele editabile, iar calea un câmp de același fel din formularul lui din
 * admin, cu aceleași limite, opțiuni și câmpuri obligatorii.
 */
final class VisualEditController
{
    public function __construct(private readonly VisualEdit $edit) {}

    /** Un text. */
    public function text(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->target(),
            'locale' => ['required', 'string', Rule::in(Locales::all())],
            'value' => ['present', 'nullable', 'string', 'max:5000'],
        ]);

        [$model, $path] = $this->find($data);
        $field = $this->edit->field($model, $path) ?? abort(422);
        $value = trim((string) VisualEdit::clean($data['value'] ?? ''));

        if ($value === '' && $field['required']) {
            throw ValidationException::withMessages(['value' => __('admin.visual.required')]);
        }

        if (mb_strlen($value) > $field['max']) {
            throw ValidationException::withMessages(['value' => __('admin.visual.too_long', ['max' => $field['max']])]);
        }

        return $this->saved($model, $this->edit->write($model, $path, $data['locale'], $value === '' ? null : $value));
    }

    /** O alegere cu imagini (Field::pick): una dintre opțiunile formularului din admin. */
    public function pick(Request $request): JsonResponse
    {
        $data = $request->validate([...$this->target(), 'value' => ['present', 'nullable', 'string', 'max:200']]);

        [$model, $path] = $this->find($data);
        $choice = $this->edit->choice($model, $path);
        $field = $choice !== null && $choice['field']->type === 'pick' ? $choice['field'] : abort(422);
        $value = filled($data['value']) ? (string) $data['value'] : null;

        if ($value === null ? $field->required : ! array_key_exists($value, $field->resolvedOptions())) {
            throw ValidationException::withMessages(['value' => __('admin.visual.choose')]);
        }

        return $this->saved($model, $this->edit->put($model, $path, static fn (): ?string => $value));
    }

    /**
     * O imagine (Field::image): una nouă, încărcată acum (variantele se fac pe loc, ca pagina reîncărcată
     * să o arate), una din bibliotecă sau niciuna. Textul alternativ se păstrează pe imagine, ca în admin.
     */
    public function image(Request $request, MediaLibrary $library): JsonResponse
    {
        $primary = Locales::default();
        $data = $request->validate([
            ...$this->target(),
            'media' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb')],
            'alt' => ['nullable', 'array:'.implode(',', Locales::all())],
            'alt.*' => ['nullable', 'string', 'max:200'],
            'remove' => ['nullable', 'boolean'],
        ]);

        [$model, $path] = $this->find($data);
        $choice = $this->edit->choice($model, $path);
        $field = $choice !== null && $choice['field']->type === 'image' ? $choice['field'] : abort(422);
        $file = $request->file('file');
        $alt = array_filter(array_map(static fn (?string $text): string => trim((string) $text), (array) ($data['alt'] ?? [])));

        if ($request->boolean('remove')) {
            if ($field->required) {
                throw ValidationException::withMessages(['media' => __('admin.visual.required_image')]);
            }

            return $this->saved($model, $this->edit->put($model, $path, static fn (): null => null));
        }

        if (blank($alt[$primary] ?? null)) {
            throw ValidationException::withMessages(['alt.'.$primary => __('admin.visual.alt_required', ['locale' => Locales::name($primary)])]);
        }

        if ($file instanceof UploadedFile) {
            abort_unless($request->user()?->can(Permission::ManageMedia->value), 403);

            try {
                $media = $library->store($file, $alt, $field->preset, by: $request->user(), processing: 'now');
            } catch (InvalidImage $e) {
                throw ValidationException::withMessages(['file' => $e->getMessage()]);
            }
        } else {
            $media = isset($data['media']) ? Media::query()->find($data['media']) : null;

            if ($media === null || ! $media->isReady()) {
                throw ValidationException::withMessages(['media' => __('admin.visual.choose_image')]);
            }

            if ($alt !== (array) $media->alt) {
                $media->update(['alt' => $alt]);
            }
        }

        return $this->saved($model, $this->edit->put($model, $path, static fn (): int => (int) $media->getKey()));
    }

    /** Imaginile din bibliotecă, cele mai noi întâi, pentru alegerea din panoul de pe pagină. */
    public function media(Request $request): JsonResponse
    {
        $page = Media::query()->where('status', 'ready')->latest('id')->paginate(24, ['id', 'basename', 'alt', 'width', 'height', 'variants', 'status', 'preset', 'has_alpha', 'mime']);

        return response()->json([
            'items' => $page->getCollection()->map(static fn (Media $media): array => [
                'id' => $media->getKey(),
                'url' => $media->fallbackUrl(320),
                'alt' => (array) $media->alt,
                'name' => $media->basename,
            ])->values(),
            'next' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ]);
    }

    /** @return array<string, list<mixed>> ce spune unde se scrie */
    private function target(): array
    {
        return [
            'model' => ['required', 'string', 'max:20'],
            'id' => ['required', 'integer', 'min:1'],
            'path' => ['required', 'array', 'min:1', 'max:4'],
            'path.*' => ['required'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: Model, 1: list<string|int>}
     */
    private function find(array $data): array
    {
        $class = VisualEdit::modelClass((string) $data['model']) ?? abort(404);

        // Numerele rândurilor vin ca numere (JSON) sau ca text de cifre (formularul cu imaginea).
        $path = array_map(static fn (mixed $part): string|int => is_int($part) || ctype_digit((string) $part) ? (int) $part : (string) $part, array_values((array) $data['path']));

        return [$class::query()->findOrFail($data['id']), $path];
    }

    private function saved(Model $model, bool $written): JsonResponse
    {
        abort_unless($written, 422);
        $model->save();

        return response()->json(['saved' => true]);
    }
}
