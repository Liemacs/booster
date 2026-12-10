<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Enums\SiteIcon;
use App\Models\Page;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Paginile cu structură fixă. Câmpurile fiecăreia vin din șablonul ei
 * (config/pages.php): din admin se schimbă textele și imaginile, nu
 * structura. Paginile nu se adaugă și nu se șterg de aici.
 */
final class PageResource extends PublishedResource
{
    /** Prefixul câmpurilor de conținut în formular: „c__hero__title” ↔ content['hero.title']. */
    private const string PREFIX = 'c__';

    public static function key(): string
    {
        return 'pages';
    }

    public static function model(): string
    {
        return Page::class;
    }

    public static function icon(): string
    {
        return 'layout';
    }

    protected static function nameAttribute(): string
    {
        return 'title';
    }

    public static function creatable(): bool
    {
        return false;
    }

    public static function sections(?Model $record): array
    {
        $sections = [
            Section::make(__('admin.sections.page'), [
                Field::translatable('title')->required()->max(120),
            ])->description(__('admin.sections.page_description')),
        ];

        $template = $record?->template ?? 'text';

        foreach (config('pages.templates.'.$template, []) as $section => $fields) {
            $sections[] = Section::make(
                self::text('page_sections', $template, $section) ?? $section,
                array_map(static fn (string $field, string|array $type): Field => self::contentField($template, $section, $field, $type), array_keys($fields), $fields),
            );
        }

        if ($record !== null && ! $record->isHome()) {
            $sections[] = self::addressSection();
        }

        return [
            ...$sections,
            self::seoSection('title', 'seo_description'),
            Section::make(__('admin.sections.faq'), [Field::faqs()])->description(__('admin.sections.faq_description')),
            self::publishingSection(),
            self::reviewSection(),
        ];
    }

    public static function query(): Builder
    {
        return Page::query()->select([...self::statusSelect(), 'key', 'template', 'title']);
    }

    public static function columns(): array
    {
        return [
            Column::make('title', __('admin.fields.title'))->primary()->searchable()->sortable(),
            Column::make('path', __('admin.columns.address'))->visibleFrom('48rem'),
            ...self::statusColumns(),
        ];
    }

    public static function filters(): array
    {
        return [];
    }

    public static function row(Model $record): array
    {
        $locale = Locales::default();

        return [
            ...self::statusValues($record),
            'title' => $record->tr('title', $locale) ?? '—',
            'path' => $record->publicPath($locale) ?? '—',
        ];
    }

    public static function deletionBlocker(Model $record): ?string
    {
        return __('admin.resources.pages.fixed');
    }

    public static function values(Model $record): array
    {
        $values = parent::values($record);

        foreach (self::contentKeys($record) as $name => $key) {
            $values[$name] = $record->value($key);
        }

        return $values;
    }

    public static function save(Model $record, array $values): Model
    {
        $content = $record->content ?? [];

        foreach (self::contentKeys($record) as $name => $key) {
            $content[$key] = $values[$name] ?? null;
            unset($values[$name]);
        }

        $record->content = array_filter($content, static fn (mixed $value): bool => $value !== null && $value !== []);

        return parent::save($record, $values);
    }

    /** @return array<string, string> numele câmpului din formular → cheia din `content` */
    private static function contentKeys(Model $record): array
    {
        $keys = [];

        foreach (config('pages.templates.'.$record->template, []) as $section => $fields) {
            foreach (array_keys($fields) as $field) {
                $keys[self::PREFIX.$section.'__'.$field] = $section.'.'.$field;
            }
        }

        return $keys;
    }

    /** Numele din formular al unui câmp de conținut: „hero.title” → c__hero__title. */
    public static function contentFieldName(string $key): string
    {
        return self::PREFIX.str_replace('.', '__', $key);
    }

    /**
     * Eticheta sau indiciul unei secțiuni / al unui câmp: întâi cel al șablonului
     * (admin.page_sections.home.hero), apoi cel comun (admin.page_sections.hero).
     */
    private static function text(string $group, string $template, string ...$path): ?string
    {
        foreach (['admin.'.$group.'.'.$template.'.'.implode('.', $path), 'admin.'.$group.'.'.implode('.', $path)] as $key) {
            if (trans()->has($key) && is_string(__($key))) {
                return __($key);
            }
        }

        return null;
    }

    /** @param string|array{type: string, fields?: array<string, string>, max?: int} $type */
    private static function contentField(string $template, string $section, string $name, string|array $type): Field
    {
        $definition = is_array($type) ? $type : ['type' => $type];
        $field = self::typedField(self::PREFIX.$section.'__'.$name, $definition['type']);

        if ($definition['type'] === 'list') {
            $field->of(...array_map(
                static fn (string $sub, string $subType): Field => self::typedField($sub, $subType)->label(__('admin.page_fields.'.$sub)),
                array_keys($definition['fields'] ?? []),
                $definition['fields'] ?? [],
            ))->limit($definition['max'] ?? 12);
        }

        return $field->label(__('admin.page_fields.'.$name))->hint(self::text('page_hints', $template, $section, $name));
    }

    /** Câmpul din formular al unui tip din config/pages.php. */
    private static function typedField(string $name, string $type): Field
    {
        return match ($type) {
            'image' => Field::image($name),
            'text' => Field::translatable($name)->multiline(3)->max(2000),
            'rich' => Field::translatable($name)->rich('basic'),
            'full' => Field::translatable($name)->rich('full'),
            'plain' => Field::text($name)->max(40),
            'toggle' => Field::toggle($name),
            'list' => Field::list($name),
            'icon' => Field::pick($name, SiteIcon::class),
            default => Field::translatable($name)->max(200),
        };
    }
}
