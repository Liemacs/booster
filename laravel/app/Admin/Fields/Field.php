<?php

declare(strict_types=1);

namespace App\Admin\Fields;

use App\Dashboard\Editor\EditorSchema;
use App\Dashboard\Forms\Translatable;
use App\Models\Media;
use App\Support\Locales;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Un câmp al unui formular din admin: ce valoare ține, cum se validează și
 * cu ce componentă a templatului se desenează (resources/views/admin/fields).
 *
 *   Field::translatable('name')->required()->max(120)
 *   Field::translatable('description')->textarea(4)->max(800)
 *   Field::translatable('body')->rich('full')
 *   Field::select('case_study_id')->options(CaseStudyResource::caseOptions(...))
 *   Field::pick('tint', Tint::class)              (alegere cu imagini: culori, pictograme, memoji)
 *   Field::image('bottle_image_id')->preset('bottle')
 *   Field::toggle('is_published')
 *   Field::list('steps')->of(Field::translatable('title'), Field::image('image'))->limit(8)
 *
 * Eticheta și indiciul vin din fișierele de limbă, după numele câmpului
 * (admin.fields.{name}, admin.hints.{name}), dacă nu sunt date explicit.
 */
final class Field
{
    public ?string $label = null;

    public ?string $hint = null;

    public bool $required = false;

    public ?int $max = null;

    public int $rows = 3;

    /** input | textarea | rich — pentru câmpurile traduse */
    public string $control = 'input';

    public string $schema = 'basic';

    /** @var array<string, string>|Closure(): array<string, string> */
    public array|Closure $options = [];

    public ?string $placeholder = null;

    public ?string $prefix = null;

    public string $preset = 'photo';

    public string $inputType = 'text';

    public ?int $min = null;

    public ?int $limit = null;

    /** @var list<mixed> reguli de validare în plus */
    public array $rules = [];

    /** @var list<Field> câmpurile fiecărui rând, la o listă (Field::list) */
    public array $fields = [];

    /** @var (Closure(string): ?Swatch)|null imaginea fiecărei opțiuni, la o alegere vizuală (Field::pick) */
    public ?Closure $swatches = null;

    /** Pătrățele late, pentru imaginile late (desene, logo-uri), la o alegere vizuală. */
    public bool $wide = false;

    private function __construct(public readonly string $name, public readonly string $type) {}

    public static function text(string $name): self
    {
        return new self($name, 'text');
    }

    public static function textarea(string $name, int $rows = 3): self
    {
        $field = new self($name, 'textarea');
        $field->rows = $rows;

        return $field;
    }

    /** Un text pe limbi (limbă → text). */
    public static function translatable(string $name): self
    {
        return new self($name, 'translatable');
    }

    public static function select(string $name): self
    {
        return new self($name, 'select');
    }

    /**
     * O alegere în care fiecare opțiune se vede: culoarea, pictograma, memoji-ul sau desenul, nu doar numele.
     * Cu un enum care are imagini (HasSwatch), opțiunile și imaginile vin din el.
     *
     * @param  class-string<\BackedEnum&HasSwatch>|null  $enum
     */
    public static function pick(string $name, ?string $enum = null): self
    {
        $field = new self($name, 'pick');

        if ($enum !== null) {
            $field->options = $enum::options(...);
            $field->swatches = static fn (string $value): ?Swatch => $enum::tryFrom($value)?->swatch();
        }

        return $field;
    }

    /** @param  Closure(string): ?Swatch  $swatches */
    public function swatches(Closure $swatches): self
    {
        $this->swatches = $swatches;

        return $this;
    }

    /** Opțiunile au imagini late (desene, logo-uri): pătrățelele se lățesc. */
    public function wide(): self
    {
        $this->wide = true;

        return $this;
    }

    /** Imaginea unei opțiuni a unei alegeri vizuale. */
    public function swatchFor(?string $value): ?Swatch
    {
        return $value === null || $this->swatches === null ? null : ($this->swatches)($value);
    }

    /** Mai multe valori dintr-o listă (de ex. elementele asemănătoare). */
    public static function multiple(string $name): self
    {
        return new self($name, 'multiple');
    }

    /** O imagine din biblioteca media: încărcare, previzualizare, text alternativ obligatoriu. */
    public static function image(string $name): self
    {
        return new self($name, 'image');
    }

    public static function toggle(string $name): self
    {
        return new self($name, 'toggle');
    }

    public static function number(string $name): self
    {
        return new self($name, 'number');
    }

    public static function date(string $name): self
    {
        return new self($name, 'date');
    }

    /** Slug-ul într-o limbă; gol = se generează din nume la salvare. */
    public static function slug(string $locale): self
    {
        $field = new self('slug_'.$locale, 'text');
        $field->label = __('admin.fields.slug', ['locale' => Locales::name($locale)]);
        $field->hint = __('admin.hints.slug');
        $field->max = 110;
        $field->rules = ['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];

        return $field;
    }

    /** Care traduceri mai așteaptă să fie verificate (câte un comutator pe limbă secundară). */
    public static function review(string $name = 'review_locales'): self
    {
        return new self($name, 'review');
    }

    /** Întrebări frecvente: o listă de întrebări cu răspuns, pe limbi. */
    public static function faqs(string $name = 'faqs'): self
    {
        return new self($name, 'faqs');
    }

    /** O listă de texte pe limbi (de ex. motivele din formularul de contact). */
    public static function lines(string $name): self
    {
        return new self($name, 'lines');
    }

    /**
     * O listă de rânduri, fiecare cu câmpurile lui (->of(...)): texte pe limbi, text simplu, comutator,
     * alegere, imagine. Rândurile se adaugă, se șterg și se reordonează; ordinea este cea de pe site.
     */
    public static function list(string $name): self
    {
        return new self($name, 'list');
    }

    /** Câmpurile unui rând al listei. */
    public function of(self ...$fields): self
    {
        $this->fields = array_values($fields);

        return $this;
    }

    /**
     * Un rând gol al listei; „_key” îl ține minte între mutări (și numește imaginile alese în el).
     *
     * @return array<string, mixed>
     */
    public function newRow(): array
    {
        $row = ['_key' => Str::random(10)];

        foreach ($this->fields as $field) {
            $row[$field->name] = $field->default();
        }

        return $row;
    }

    /** Numele sub care stă, până la salvare, imaginea abia aleasă într-un rând al unei liste. */
    public static function rowUpload(string $list, string $key, string $field): string
    {
        return $list.'__'.$key.'__'.$field;
    }

    /** Previzualizarea rezultatului Google; nu ține nicio valoare. */
    public static function searchPreview(string $titleFrom, string $descriptionFrom): self
    {
        $field = new self('_search_preview', 'search-preview');
        $field->options = ['title' => $titleFrom, 'description' => $descriptionFrom];

        return $field;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function hint(?string $hint): self
    {
        $this->hint = $hint;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function max(int $max): self
    {
        $this->max = $max;

        return $this;
    }

    public function min(int $min): self
    {
        $this->min = $min;

        return $this;
    }

    public function multiline(int $rows = 3): self
    {
        $this->control = 'textarea';
        $this->rows = $rows;

        return $this;
    }

    public function rich(string $schema = 'basic'): self
    {
        $this->control = 'rich';
        $this->schema = $schema;

        return $this;
    }

    /** @param array<string, string>|Closure(): array<string, string> $options */
    public function options(array|Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function prefix(?string $prefix): self
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function preset(string $preset): self
    {
        $this->preset = $preset;

        return $this;
    }

    /** email | url | tel | text */
    public function as(string $inputType): self
    {
        $this->inputType = $inputType;

        return $this;
    }

    /** Câte valori se pot alege cel mult (liste cu mai multe valori). */
    public function limit(int $limit): self
    {
        $this->limit = $limit;

        return $this;
    }

    public function rules(mixed ...$rules): self
    {
        $this->rules = [...$this->rules, ...$rules];

        return $this;
    }

    public function displayLabel(): string
    {
        return $this->label ?? __('admin.fields.'.$this->name);
    }

    public function displayHint(): ?string
    {
        if ($this->hint !== null) {
            return $this->hint;
        }

        $key = 'admin.hints.'.$this->name;

        return trans()->has($key) ? __($key) : null;
    }

    /** @return array<string, string> */
    public function resolvedOptions(): array
    {
        return $this->options instanceof Closure ? ($this->options)() : $this->options;
    }

    /** Ține o valoare în starea formularului? (previzualizarea nu ține) */
    public function holdsValue(): bool
    {
        return $this->type !== 'search-preview';
    }

    /** Valoarea de pornire a unui formular gol. */
    public function default(): mixed
    {
        return match ($this->type) {
            'translatable' => Translatable::blank(),
            'toggle' => false,
            'multiple', 'faqs', 'lines', 'list' => [],
            'review' => array_fill_keys(Locales::secondary(), false),
            'image' => ['id' => null, 'alt' => Translatable::blank(), 'url' => null, 'stored_alt' => Translatable::blank()],
            'number', 'date', 'select', 'pick' => null,
            default => '',
        };
    }

    /** Din valoarea păstrată în valoarea formularului. */
    public function hydrate(mixed $value): mixed
    {
        return match ($this->type) {
            'translatable' => Translatable::fill(is_array($value) ? $value : null),
            'toggle' => (bool) $value,
            'multiple' => array_map('strval', array_values((array) $value)),
            'review' => array_map(static fn (string $locale): bool => in_array($locale, (array) $value, true), array_combine(Locales::secondary(), Locales::secondary())),
            'image' => $this->hydrateImage($value),
            'faqs' => array_values(array_map(static fn (array $row): array => [
                'id' => $row['id'] ?? null,
                'question' => Translatable::fill($row['question'] ?? null),
                'answer' => Translatable::fill($row['answer'] ?? null),
                'is_published' => (bool) ($row['is_published'] ?? true),
            ], (array) $value)),
            'lines' => array_values(array_map(static fn (mixed $row): array => Translatable::fill(is_array($row) ? $row : null), (array) $value)),
            'list' => array_values(array_map(fn (mixed $row): array => $this->hydrateRow(is_array($row) ? $row : []), (array) $value)),
            'number' => $value === null || $value === '' ? null : (int) $value,
            'date', 'select', 'pick' => $value === null || $value === '' ? null : (string) ($value instanceof \BackedEnum ? $value->value : $value),
            default => (string) ($value ?? ''),
        };
    }

    /** Din valoarea formularului (validată) în valoarea de păstrat. */
    public function dehydrate(mixed $value): mixed
    {
        return match ($this->type) {
            'translatable' => $this->cleanTranslations((array) $value),
            'toggle' => (bool) $value,
            'multiple' => array_values(array_unique(array_map('intval', (array) $value))),
            'review' => array_keys(array_filter((array) $value)),
            'image' => $value['id'] ?? null,
            'faqs' => array_values(array_filter(array_map(fn (array $row): array => [
                'id' => $row['id'] ?? null,
                'question' => $this->trimAll((array) ($row['question'] ?? [])),
                'answer' => $this->trimAll((array) ($row['answer'] ?? [])),
                'is_published' => (bool) ($row['is_published'] ?? true),
            ], (array) $value), static fn (array $row): bool => $row['question'] !== [])),
            'lines' => array_values(array_filter(array_map(fn (mixed $row): array => $this->trimAll((array) $row), (array) $value))),
            'list' => array_values(array_filter(array_map(fn (mixed $row): array => $this->dehydrateRow((array) $row), (array) $value))),
            'number' => $value === null || $value === '' ? null : (int) $value,
            'date', 'select', 'pick' => $value === null || $value === '' ? null : (string) $value,
            default => trim((string) $value) === '' ? null : trim((string) $value),
        };
    }

    /**
     * @return array<string, list<mixed>> cale → reguli
     */
    public function validation(string $prefix): array
    {
        $path = $prefix.'.'.$this->name;
        $presence = $this->required ? 'required' : 'nullable';
        $locales = implode(',', array_keys(Translatable::locales()));

        return match ($this->type) {
            'translatable' => Translatable::rules($path, required: $this->required ? null : false, rules: ['string', 'max:'.$this->translatableMax()]),
            'text' => [$path => [$presence, 'string', 'max:'.($this->max ?? 255), ...$this->typeRules(), ...$this->rules]],
            'textarea' => [$path => [$presence, 'string', 'max:'.($this->max ?? 5000), ...$this->rules]],
            'select', 'pick' => [$path => [$presence, Rule::in(array_map('strval', array_keys($this->resolvedOptions()))), ...$this->rules]],
            'multiple' => [
                $path => ['array', ...($this->limit ? ['max:'.$this->limit] : [])],
                $path.'.*' => [Rule::in(array_map('strval', array_keys($this->resolvedOptions())))],
            ],
            'toggle' => [$path => ['boolean']],
            'number' => [$path => [$presence, 'integer', ...($this->min !== null ? ['min:'.$this->min] : []), ...($this->max !== null ? ['max:'.$this->max] : []), ...$this->rules]],
            'date' => [$path => [$presence, 'date_format:Y-m-d']],
            'review' => [$path => ['array'], $path.'.*' => ['boolean']],
            'image' => [
                $path.'.id' => [$this->required ? 'required_without:uploads.'.$this->name : 'nullable', 'integer', Rule::exists(Media::class, 'id')],
                // Textul alternativ este obligatoriu de îndată ce există o imagine.
                $path.'.alt' => ['array:'.$locales],
                $path.'.alt.'.Translatable::primary() => ['required_with:'.$path.'.id,uploads.'.$this->name, 'nullable', 'string', 'max:200'],
                $path.'.alt.*' => ['nullable', 'string', 'max:200'],
                'uploads.'.$this->name => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb')],
            ],
            'faqs' => [
                $path => ['array', 'max:30'],
                $path.'.*.question' => ['array:'.$locales],
                $path.'.*.question.'.Translatable::primary() => ['required', 'string', 'max:300'],
                $path.'.*.question.*' => ['nullable', 'string', 'max:300'],
                $path.'.*.answer' => ['array:'.$locales],
                $path.'.*.answer.'.Translatable::primary() => ['required', 'string', 'max:3000'],
                $path.'.*.answer.*' => ['nullable', 'string', 'max:3000'],
                $path.'.*.is_published' => ['boolean'],
            ],
            'lines' => [
                $path => ['array', 'max:'.($this->limit ?? 20)],
                $path.'.*' => ['array:'.$locales],
                $path.'.*.'.Translatable::primary() => ['required', 'string', 'max:'.($this->max ?? 120)],
                $path.'.*.*' => ['nullable', 'string', 'max:'.($this->max ?? 120)],
            ],
            'list' => array_merge(
                [$path => ['array', 'max:'.($this->limit ?? 20)], $path.'.*' => ['array'], $path.'.*._key' => ['required', 'string', 'regex:/^[A-Za-z0-9]{1,20}$/']],
                ...array_map(static fn (self $field): array => $field->type === 'image' ? $field->rowImageRules($path.'.*') : $field->validation($path.'.*'), $this->fields),
            ),
            default => [],
        };
    }

    /**
     * Regulile imaginii dintr-un rând: imaginea păstrată trebuie să existe și are text alternativ în limba
     * principală. Imaginile abia alese se verifică la salvare (HandlesFormFields), după numele lor.
     *
     * @return array<string, list<mixed>>
     */
    private function rowImageRules(string $prefix): array
    {
        $path = $prefix.'.'.$this->name;
        $locales = implode(',', array_keys(Translatable::locales()));

        return [
            $path.'.id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            $path.'.alt' => ['array:'.$locales],
            $path.'.alt.'.Translatable::primary() => ['required_with:'.$path.'.id', 'nullable', 'string', 'max:200'],
            $path.'.alt.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> cale → nume în mesajele de eroare */
    public function attributes(string $prefix): array
    {
        $path = $prefix.'.'.$this->name;
        $label = mb_strtolower($this->displayLabel());

        return match ($this->type) {
            'translatable' => Translatable::attributes($path, $label),
            'image' => [
                $path.'.id' => $label,
                $path.'.alt.'.Translatable::primary() => mb_strtolower(__('admin.fields.alt')),
                'uploads.'.$this->name => $label,
            ],
            'faqs' => [
                $path.'.*.question.'.Translatable::primary() => mb_strtolower(__('admin.fields.question')),
                $path.'.*.answer.'.Translatable::primary() => mb_strtolower(__('admin.fields.answer')),
            ],
            'lines' => [$path.'.*.'.Translatable::primary() => $label],
            'list' => array_merge([$path => $label], ...array_map(static fn (self $field): array => $field->type === 'image'
                ? [$path.'.*.'.$field->name.'.id' => mb_strtolower($field->displayLabel()), $path.'.*.'.$field->name.'.alt.'.Translatable::primary() => mb_strtolower(__('admin.fields.alt'))]
                : $field->attributes($path.'.*'), $this->fields)),
            default => [$path => $label],
        };
    }

    /** Un text formatat ca text simplu, cu rândurile lui: așa îl vede cine nu poate edita. */
    public static function plainText(string $html): string
    {
        $text = preg_replace('#<br\s*/?>|</(p|li|h[1-6]|blockquote|pre)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }

    public function translatableMax(): int
    {
        return $this->max ?? ($this->control === 'rich' ? EditorSchema::MAX_LENGTH : ($this->control === 'textarea' ? 5000 : 255));
    }

    /** @return list<string> */
    private function typeRules(): array
    {
        return match ($this->inputType) {
            'email' => ['email'],
            'url' => ['url:http,https'],
            default => [],
        };
    }

    /**
     * Un rând păstrat, în starea formularului (cu „_key”, ca să poată fi mutat).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function hydrateRow(array $row): array
    {
        $state = ['_key' => Str::random(10)];

        foreach ($this->fields as $field) {
            $state[$field->name] = array_key_exists($field->name, $row) ? $field->hydrate($row[$field->name]) : $field->default();
        }

        return $state;
    }

    /**
     * Un rând de păstrat: doar valorile completate, fără „_key”. Un rând fără niciun text, alegere sau
     * imagine (cel mult cu comutatoare) nu se păstrează.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function dehydrateRow(array $row): array
    {
        $values = [];

        foreach ($this->fields as $field) {
            $value = $field->dehydrate($row[$field->name] ?? $field->default());

            if ($value !== null && $value !== [] && $value !== false) {
                $values[$field->name] = $value;
            }
        }

        return array_filter($values, static fn (mixed $value): bool => ! is_bool($value)) === [] ? [] : $values;
    }

    /** @return array{id: int|null, alt: array<string, string>, url: string|null, stored_alt: array<string, string>} */
    private function hydrateImage(mixed $value): array
    {
        $media = $value instanceof Media ? $value : (is_numeric($value) ? Media::query()->find((int) $value) : null);

        if ($media === null) {
            return $this->default();
        }

        $alt = Translatable::fill($media->alt);

        return ['id' => $media->getKey(), 'alt' => $alt, 'url' => $media->fallbackUrl(480), 'stored_alt' => $alt];
    }

    /**
     * Textele goale nu se păstrează; cele formatate se curăță (browserului nu i se dă crezare).
     *
     * @param  array<string, string|null>  $value
     * @return array<string, string>|null
     */
    private function cleanTranslations(array $value): ?array
    {
        $clean = [];

        foreach (array_keys(Translatable::locales()) as $locale) {
            $text = (string) ($value[$locale] ?? '');
            $text = $this->control === 'rich' ? EditorSchema::preset($this->schema)->sanitize($text) : trim($text);

            if ($text !== '') {
                $clean[$locale] = $text;
            }
        }

        return $clean === [] ? null : $clean;
    }

    /** @param array<string, mixed> $texts @return array<string, string> */
    private function trimAll(array $texts): array
    {
        return array_filter(
            array_map(static fn (mixed $text): string => trim((string) $text), array_intersect_key($texts, Translatable::locales())),
            static fn (string $text): bool => $text !== '',
        );
    }
}
