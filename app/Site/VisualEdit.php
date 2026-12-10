<?php

declare(strict_types=1);

namespace App\Site;

use App\Admin\Fields\Field;
use App\Admin\Resources\PageResource;
use App\Admin\Resources\Registry;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Editarea pe pagină: un om din echipă deschide o pagină a site-ului cu „?editare” și schimbă textele
 * cu un clic pe ele (resources/js/visual-edit.js).
 *
 * Cât se desenează pagina, fiecare text citit dintr-un model (tr, trList, rândurile listelor, textele
 * paginilor fixe) primește la capete câte un semn invizibil cu numărul lui. Scriptul găsește semnele,
 * le șterge și leagă elementul dintre ele de câmpul din care vine. Lista câmpurilor (ce model, ce cale,
 * eticheta, lungimea maximă) pleacă în pagină; salvarea o verifică din nou pe server
 * (App\Http\Controllers\Admin\VisualEditController), după aceleași definiții ca formularul din admin.
 *
 * Doar textele simple se editează așa; textul formatat (articolele) rămâne pentru formularul din admin.
 * Semnele se pun numai cât se desenează paginile publice ale unei cereri de editare: cache-ul de
 * conținut nu păstrează nimic din ele (App\Support\ContentCache).
 */
final class VisualEdit
{
    public const string QUERY = 'editare';

    private const string START = "\u{2062}";

    private const string END = "\u{2063}";

    /** Cifrele numărului unui text, în baza 4. */
    private const array DIGITS = ["\u{200C}", "\u{200D}", "\u{2060}", "\u{2061}"];

    /** Modelele care se pot edita pe pagină, după numele scurt din listă. */
    private const array MODELS = [
        'service' => Service::class,
        'case' => CaseStudy::class,
        'article' => Article::class,
        'page' => Page::class,
        'faq' => Faq::class,
        'category' => ArticleCategory::class,
        'client' => Client::class,
    ];

    private bool $requested = false;

    private bool $marking = false;

    /** @var list<array<string, mixed>> */
    private array $entries = [];

    /** @var array<string, int> textul deja notat → numărul lui */
    private array $known = [];

    /** @var array<string, array<string, Field>> model → nume → câmp */
    private array $forms = [];

    /** @var array<string, list<array<string, mixed>>> listele de opțiuni ale alegerilor de pe pagină */
    private array $choices = [];

    /** Cheia unui rând de listă care spune, în modul de editare, de unde vine rândul. */
    public const string ROW = '@edit';

    /** Cererea vine de la cineva din echipă care a cerut modul de editare (middleware-ul site-ului). */
    public function request(): void
    {
        $this->reset();
        $this->requested = true;
    }

    /** O cerere nouă pornește fără nimic din cea dinainte (servere care țin aplicația între cereri, teste). */
    public function reset(): void
    {
        $this->requested = false;
        $this->marking = false;
        $this->entries = [];
        $this->known = [];
        $this->forms = [];
        $this->choices = [];
    }

    public function requested(): bool
    {
        return $this->requested;
    }

    /** Începe desenarea paginii: de aici încolo textele primesc semne (un view composer al site-ului). */
    public function begin(): void
    {
        $this->marking = $this->requested;
    }

    public function active(): bool
    {
        return $this->marking;
    }

    /**
     * Ce întorc modelele când citesc un text: neschimbat, în afara desenării unei pagini în modul de editare.
     *
     * @param  list<string|int>  $path
     */
    public static function text(Model $model, array $path, string $locale, ?string $text): ?string
    {
        $edit = app(self::class);

        return $edit->marking ? $edit->mark($model, $path, $locale, $text) : $text;
    }

    /**
     * Textul unui câmp, cu semnele lui, dacă se poate edita pe pagină.
     *
     * @param  list<string|int>  $path  [atribut] · [atribut, rând, câmp] · [atribut, element] · ['content', 'hero.title', …]
     */
    public function mark(Model $model, array $path, string $locale, ?string $text): ?string
    {
        if (! $this->marking || $text === null || trim($text) === '' || ! $model->exists) {
            return $text;
        }

        $alias = array_search($model::class, self::MODELS, true);
        $field = $alias === false ? null : $this->field($model, $path);

        if ($field === null) {
            return $text;
        }

        $key = $alias.':'.$model->getKey().':'.implode('/', $path).':'.$locale;

        if (! array_key_exists($key, $this->known)) {
            $this->known[$key] = count($this->entries);
            $this->entries[] = [
                'model' => $alias,
                'id' => $model->getKey(),
                'path' => $path,
                'locale' => $locale,
                'value' => $text,
                'label' => $field['label'],
                'multiline' => $field['multiline'],
                'max' => $field['max'],
                'required' => $field['required'],
                'admin' => $this->adminUrl($model),
            ];
        }

        $code = self::encode($this->known[$key]);

        return self::START.$code.$text.self::END.$code;
    }

    /**
     * Pune un text nou la locul lui în model (fără să salveze). false: locul nu există (un rând șters între timp).
     *
     * @param  list<string|int>  $path  o cale pentru care field() a spus că este un text simplu
     */
    public function write(Model $model, array $path, string $locale, ?string $value): bool
    {
        return $this->put($model, $path, static function (mixed $texts) use ($locale, $value): array {
            $texts = is_array($texts) ? $texts : [];

            if ($value === null) {
                unset($texts[$locale]);
            } else {
                $texts[$locale] = $value;
            }

            return $texts;
        });
    }

    /**
     * Schimbă valoarea de la o cale (fără să salveze): `$change` primește valoarea de acum și o întoarce pe cea nouă.
     * false: locul nu există (un rând șters între timp).
     *
     * @param  list<string|int>  $path
     * @param  \Closure(mixed): mixed  $change
     */
    public function put(Model $model, array $path, \Closure $change): bool
    {
        // Unde stă valoarea: o coloană a modelului sau o cheie din `content` (paginile fixe).
        [$attribute, $key, $rest] = $model instanceof Page
            ? ['content', (string) $path[1], array_slice($path, 2)]
            : [(string) $path[0], null, array_slice($path, 1)];

        $stored = $model->getAttribute($attribute);
        $stored = $stored instanceof \BackedEnum ? $stored->value : $stored;

        if ($key === null && $rest === []) {
            $model->setAttribute($attribute, $change($stored));

            return true;
        }

        $stored = (array) ($stored ?? []);
        $current = $key === null ? $stored : ($stored[$key] ?? null);

        if ($rest === []) {
            $current = $change($current);
        } elseif (count($rest) === 1) {
            if (! is_array($current) || ! array_key_exists($rest[0], $current)) {
                return false;
            }

            $current[$rest[0]] = $change($current[$rest[0]]);
        } else {
            [$index, $name] = $rest;

            if (! is_array($current) || ! is_array($current[$index] ?? null)) {
                return false;
            }

            $current[$index][$name] = $change($current[$index][$name] ?? null);
        }

        if ($key !== null) {
            $stored[$key] = $current;
            $current = $stored;
        }

        $model->setAttribute($attribute, $current);

        return true;
    }

    /**
     * Valoarea de acum de la o cale (o pictogramă, id-ul unei imagini).
     *
     * @param  list<string|int>  $path
     */
    public function read(Model $model, array $path): mixed
    {
        [$attribute, $rest] = $model instanceof Page ? ['content', array_slice($path, 1)] : [(string) $path[0], array_slice($path, 1)];
        $value = $model->getAttribute($attribute);

        foreach ($rest as $part) {
            $value = is_array($value) ? ($value[$part] ?? null) : null;
        }

        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    /**
     * O imagine sau o alegere cu imagini (pictogramă, memoji, logo) de pe pagină: întoarce numărul
     * (numerele) de pus în data-ve-slot pe elementul ei, sau null în afara modului de editare.
     *
     * @param  list<string|int>  ...$paths
     */
    public static function slot(Model $model, array ...$paths): ?string
    {
        $edit = app(self::class);

        if (! $edit->marking || ! $model->exists) {
            return null;
        }

        $numbers = array_filter(array_map(static fn (array $path): ?int => $edit->register($model, $path), $paths), static fn (?int $number): bool => $number !== null);

        return $numbers === [] ? null : implode(' ', $numbers);
    }

    /**
     * Ca slot(), pentru un câmp al unui rând de listă (rândurile știu, în modul de editare, de unde vin).
     *
     * @param  array<string, mixed>  $row
     */
    public static function rowSlot(array $row, string $name): ?string
    {
        $source = $row[self::ROW] ?? null;

        return is_array($source) ? self::slot($source[0], [...$source[1], $name]) : null;
    }

    /**
     * De unde vine un rând de listă, ținut în rând doar cât se desenează o pagină în modul de editare.
     *
     * @param  list<string|int>  $path
     * @return array<string, array{0: Model, 1: list<string|int>}>
     */
    public static function rowSource(Model $model, array $path): array
    {
        return app(self::class)->marking ? [self::ROW => [$model, $path]] : [];
    }

    private function register(Model $model, array $path): ?int
    {
        $alias = array_search($model::class, self::MODELS, true);
        $found = $alias === false ? null : $this->choice($model, $path);

        if ($found === null) {
            return null;
        }

        $key = $alias.':'.$model->getKey().':'.implode('/', $path);

        if (array_key_exists($key, $this->known)) {
            return $this->known[$key];
        }

        $field = $found['field'];
        $value = $this->read($model, $path);
        $entry = [
            'kind' => $field->type === 'image' ? 'image' : 'pick',
            'model' => $alias,
            'id' => $model->getKey(),
            'path' => $path,
            'locale' => app()->getLocale(),
            'label' => $found['label'],
            'required' => $field->required,
            'value' => $value,
            'admin' => $this->adminUrl($model),
        ];

        if ($field->type === 'image') {
            $media = is_int($value) ? Media::query()->find($value) : null;
            $entry['image'] = $media?->isReady() ? ['url' => $media->fallbackUrl(640), 'alt' => (array) $media->alt] : null;
        } else {
            $entry['options'] = $this->options($field);
            $entry['wide'] = $field->wide;
        }

        $this->known[$key] = count($this->entries);
        $this->entries[] = $entry;

        return $this->known[$key];
    }

    /** Opțiunile unei alegeri cu imagini, o singură dată pe pagină pentru fiecare listă de opțiuni. */
    private function options(Field $field): string
    {
        $options = [];

        foreach ($field->resolvedOptions() as $value => $label) {
            $swatch = $field->swatchFor((string) $value);
            $options[] = ['value' => (string) $value, 'label' => $label, 'swatch' => $swatch === null ? null : ['kind' => $swatch->kind, 'value' => $swatch->value, 'dark' => $swatch->dark]];
        }

        $key = md5((string) json_encode($options));
        $this->choices[$key] ??= $options;

        return $key;
    }

    /** @return array<string, list<array<string, mixed>>> listele de opțiuni ale alegerilor de pe pagină */
    public function choices(): array
    {
        return $this->choices;
    }

    /** Pictogramele site-ului folosite de opțiuni: le desenează un sprite ascuns al modului de editare. @return list<string> */
    public function icons(): array
    {
        $icons = [];

        foreach ($this->choices as $options) {
            foreach ($options as $option) {
                if (($option['swatch']['kind'] ?? null) === 'icon') {
                    $icons[$option['swatch']['value']] = true;
                }
            }
        }

        return array_keys($icons);
    }

    /** @return list<array<string, mixed>> textele notate pe pagina aceasta */
    public function entries(): array
    {
        return $this->entries;
    }

    /** Semnele, pentru scriptul paginii. @return array{start: string, end: string, digits: list<string>} */
    public static function signs(): array
    {
        return ['start' => self::START, 'end' => self::END, 'digits' => self::DIGITS];
    }

    /** Un text fără semne (pentru tot ce nu e de văzut pe pagină). */
    public static function clean(?string $text): ?string
    {
        return $text === null ? null : str_replace([self::START, self::END, ...self::DIGITS], '', $text);
    }

    /** @return class-string<Model>|null */
    public static function modelClass(string $alias): ?string
    {
        return self::MODELS[$alias] ?? null;
    }

    /**
     * Ce se știe despre câmpul de text de la o cale: eticheta, dacă are mai multe rânduri, lungimea maximă.
     * null: calea nu este un text simplu al modelului (nu se editează pe pagină).
     *
     * @param  list<string|int>  $path
     * @return array{label: string, multiline: bool, max: int, required: bool}|null
     */
    public function field(Model $model, array $path): ?array
    {
        if ($model instanceof Faq) {
            return match ($path) {
                ['question'] => ['label' => __('admin.fields.question'), 'multiline' => true, 'max' => 300, 'required' => true],
                ['answer'] => ['label' => __('admin.fields.answer'), 'multiline' => true, 'max' => 2000, 'required' => true],
                default => null,
            };
        }

        $found = $this->locate($model, $path);
        $field = $found['field'] ?? null;
        $text = $field !== null && match ($found['shape']) {
            'value', 'row' => $field->type === 'translatable' && $field->control !== 'rich',
            'item' => $field->type === 'lines',
        };

        return $text ? [
            'label' => $found['label'],
            'multiline' => $field->control === 'textarea',
            'max' => $field->max ?? ($field->control === 'textarea' ? 2000 : 200),
            'required' => $field->required,
        ] : null;
    }

    /**
     * O alegere cu imagini (Field::pick) sau o imagine (Field::image) de la o cale; null altfel.
     *
     * @param  list<string|int>  $path
     * @return array{field: Field, label: string}|null
     */
    public function choice(Model $model, array $path): ?array
    {
        $found = $model instanceof Faq ? null : $this->locate($model, $path);

        return $found !== null && $found['shape'] !== 'item' && in_array($found['field']->type, ['pick', 'image'], true)
            ? ['field' => $found['field'], 'label' => $found['label']]
            : null;
    }

    /**
     * Câmpul din formularul din admin de la o cale și eticheta lui; shape: valoarea câmpului, un element
     * al unei liste de texte (item) sau câmpul unui rând (row).
     *
     * @param  list<string|int>  $path
     * @return array{field: Field, label: string, shape: 'value'|'item'|'row'}|null
     */
    private function locate(Model $model, array $path): ?array
    {
        // Paginile fixe: ['content', 'hero.title'] → câmpul c__hero__title; ['content', 'rules.items', 2, 'title'] → rândul 3.
        if ($model instanceof Page) {
            if (($path[0] ?? null) !== 'content' || ! is_string($path[1] ?? null)) {
                return null;
            }

            $name = PageResource::contentFieldName((string) $path[1]);
            $rest = array_slice($path, 2);
        } else {
            $name = (string) ($path[0] ?? '');
            $rest = array_slice($path, 1);
        }

        $field = $this->fields($model)[$name] ?? null;

        if ($field === null) {
            return null;
        }

        if ($rest === []) {
            return ['field' => $field, 'label' => $field->displayLabel(), 'shape' => 'value'];
        }

        if (count($rest) === 1 && is_int($rest[0]) && $field->type === 'lines') {
            return ['field' => $field, 'label' => $field->displayLabel().' · '.($rest[0] + 1), 'shape' => 'item'];
        }

        if (count($rest) === 2 && is_int($rest[0]) && $field->type === 'list') {
            foreach ($field->fields as $sub) {
                if ($sub->name === (string) $rest[1]) {
                    return ['field' => $sub, 'label' => $field->displayLabel().' · '.($rest[0] + 1).' · '.$sub->displayLabel(), 'shape' => 'row'];
                }
            }
        }

        return null;
    }

    /** @return array<string, Field> câmpurile formularului din admin al modelului, după nume */
    private function fields(Model $model): array
    {
        $key = $model::class.':'.$model->getKey();

        if (! isset($this->forms[$key])) {
            $resource = Registry::forModel($model::class);
            $this->forms[$key] = [];

            foreach ($resource === null ? [] : $resource::form($model)->fields() as $field) {
                $this->forms[$key][$field->name] = $field;
            }
        }

        return $this->forms[$key];
    }

    /** Pagina din admin cu toate câmpurile (la o întrebare: a paginii sau a serviciului ei). */
    private function adminUrl(Model $model): ?string
    {
        [$class, $id] = $model instanceof Faq
            ? [Relation::getMorphedModel((string) $model->faqable_type) ?? $model->faqable_type, $model->faqable_id]
            : [$model::class, $model->getKey()];
        $resource = is_string($class) ? Registry::forModel($class) : null;

        return $resource === null ? null : route('resources.edit', ['resource' => $resource::key(), 'record' => $id]);
    }

    private static function encode(int $number): string
    {
        $code = '';

        do {
            $code = self::DIGITS[$number % 4].$code;
            $number = intdiv($number, 4);
        } while ($number > 0);

        return $code;
    }
}
