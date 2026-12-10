<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Form;
use App\Admin\Fields\Section;
use App\Admin\Tables\ModelSource;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\Filter;
use App\Enums\Permission;
use App\Models\Faq;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Descrierea unui tip de conținut pentru admin: modelul, coloanele listei
 * și câmpurile formularului. Lista (App\Livewire\Admin\ResourceTable) și
 * pagina de editare (ResourceEditor) sunt aceleași pentru toate resursele;
 * diferă doar ce este descris aici.
 *
 * Textele (titluri, mesaje) vin din lang/{limbă}/admin.php, sub
 * resources.{key}.
 */
abstract class Resource
{
    /** Segmentul din adresă și cheia textelor: „services” → /admin/content/services. */
    abstract public static function key(): string;

    /** @return class-string<Model> */
    abstract public static function model(): string;

    /** @return list<Section> */
    abstract public static function sections(?Model $record): array;

    /** @return list<Column> */
    abstract public static function columns(): array;

    /**
     * Rândul din listă al unui model (cheile = numele coloanelor, plus „id”).
     *
     * @return array<string, mixed>
     */
    abstract public static function row(Model $record): array;

    public static function icon(): string
    {
        return 'file-text';
    }

    /** Cine poate schimba această resursă; ca s-o vadă ajunge perechea „view” (Permission::view). */
    public static function permission(): Permission
    {
        return Permission::ManageContent;
    }

    final public static function viewPermission(): Permission
    {
        return static::permission()->view();
    }

    /** Contul autentificat poate schimba resursa (nu doar s-o vadă)? */
    final public static function editable(): bool
    {
        return Gate::allows(static::permission()->value);
    }

    /** @return Builder<Model> interogarea listei: doar coloanele folosite, relațiile încărcate odată */
    public static function query(): Builder
    {
        return static::model()::query();
    }

    /**
     * Coloana din listă → coloana (sau calea JSON) din baza de date, pentru căutare și ordonare.
     *
     * @return array<string, string|list<string>>
     */
    public static function expressions(): array
    {
        return [];
    }

    /** @return list<Filter> */
    public static function filters(): array
    {
        return [];
    }

    public static function defaultSort(): string
    {
        return '';
    }

    /** Se pot adăuga elemente noi din admin? */
    public static function creatable(): bool
    {
        return true;
    }

    /** De ce nu se poate șterge acest element (null = se poate). */
    public static function deletionBlocker(Model $record): ?string
    {
        return null;
    }

    /** Numele unui element, pentru titluri și mesaje. */
    public static function title(Model $record): string
    {
        return (string) $record->getKey();
    }

    /** Adresa publică a elementului în limba implicită, dacă are una. */
    public static function publicPath(Model $record): ?string
    {
        return method_exists($record, 'publicPath') ? $record->publicPath(Locales::default()) : null;
    }

    final public static function form(?Model $record = null): Form
    {
        return new Form(static::sections($record));
    }

    final public static function source(): ModelSource
    {
        return new ModelSource(static::query(), static::row(...), static::expressions());
    }

    /**
     * Valorile păstrate ale unui model, după numele câmpurilor formularului.
     *
     * @return array<string, mixed>
     */
    public static function values(Model $record): array
    {
        $values = [];

        foreach (static::form($record)->fields() as $field) {
            $values[$field->name] = match ($field->type) {
                'faqs' => $record->faqs()->get()->map(static fn (Faq $faq): array => $faq->only(['id', 'question', 'answer', 'is_published']))->all(),
                'multiple' => $record->{$field->name}()->pluck($record->{$field->name}()->getRelated()->getQualifiedKeyName())->all(),
                // Doar coloanele modelului; câmpurile ținute altundeva le completează resursa.
                default => array_key_exists($field->name, $record->getAttributes()) ? $record->getAttribute($field->name) : null,
            };
        }

        return $values;
    }

    /**
     * Salvează valorile (deja validate și curățate) într-un model nou sau existent.
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(Model $record, array $values): Model
    {
        $form = static::form($record->exists ? $record : null);
        $attributes = [];

        foreach ($form->fields() as $field) {
            // Doar ce este coloană a modelului și poate fi atribuit; restul îl păstrează resursa.
            if (! in_array($field->type, ['faqs', 'multiple'], true) && $record->isFillable($field->name)) {
                $attributes[$field->name] = $values[$field->name] ?? null;
            }
        }

        $record->fill($attributes)->save();

        foreach ($form->ofType('multiple') as $field) {
            // Ordinea aleasă în formular se păstrează.
            $record->{$field->name}()->sync(
                collect($values[$field->name] ?? [])->values()->mapWithKeys(static fn (int $id, int $position): array => [$id => ['position' => $position]])->all(),
            );
        }

        foreach ($form->ofType('faqs') as $field) {
            static::syncFaqs($record, $values[$field->name] ?? []);
        }

        return $record;
    }

    public static function delete(Model $record): void
    {
        if (method_exists($record, 'faqs')) {
            $record->faqs()->delete();
        }

        $record->delete();
    }

    public static function label(string $name, array $replace = []): string
    {
        return __('admin.resources.'.static::key().'.'.$name, $replace);
    }

    /**
     * Secțiunea SEO comună: titlu, descriere, imagine Open Graph, index/follow,
     * cu previzualizarea rezultatului Google.
     */
    protected static function seoSection(string $titleFrom, string $descriptionFrom): Section
    {
        return Section::make(__('admin.sections.seo'), [
            Field::translatable('seo_title')->max(70),
            Field::translatable('seo_description')->multiline(2)->max(170),
            Field::searchPreview($titleFrom, $descriptionFrom),
            Field::image('og_image_id'),
            Field::toggle('robots_index'),
            Field::toggle('robots_follow'),
        ])->description(__('admin.sections.seo_description'));
    }

    /** Secțiunea „Traduceri de verificat”. */
    protected static function reviewSection(): Section
    {
        return Section::make(__('admin.sections.review'), [Field::review()])->aside()->muted();
    }

    /** @param list<array{id: int|null, question: array<string, string>, answer: array<string, string>, is_published: bool}> $rows */
    private static function syncFaqs(Model $record, array $rows): void
    {
        $kept = [];

        foreach (array_values($rows) as $position => $row) {
            $faq = ($row['id'] ? $record->faqs()->find($row['id']) : null) ?? $record->faqs()->make();
            $faq->fill(['question' => $row['question'], 'answer' => $row['answer'], 'is_published' => $row['is_published'], 'position' => $position])->save();
            $kept[] = $faq->getKey();
        }

        $record->faqs()->whereKeyNot($kept)->delete();
    }
}
