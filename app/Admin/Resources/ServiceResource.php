<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Enums\Memoji;
use App\Enums\ServiceIcon;
use App\Enums\ServiceVisual;
use App\Enums\SiteIcon;
use App\Enums\Tint;
use App\Models\Service;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Serviciile: cardul din evantai, cardul din pagina „Servicii" și pagina proprie. */
final class ServiceResource extends PublishedResource
{
    public static function key(): string
    {
        return 'services';
    }

    public static function model(): string
    {
        return Service::class;
    }

    public static function icon(): string
    {
        return 'layers';
    }

    protected static function nameAttribute(): string
    {
        return 'name';
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.content'), [
                Field::translatable('name')->required()->max(80),
                Field::translatable('menu_label')->max(60),
                Field::translatable('tag')->max(60),
                Field::translatable('headline')->multiline(2)->max(160),
                Field::translatable('lead')->multiline(3)->max(400),
                Field::lines('facts')->max(80)->limit(2),
                Field::lines('stickers')->max(40)->limit(2),
            ]),
            Section::make(__('admin.sections.service_card'), [
                Field::translatable('card_title')->max(60),
                Field::translatable('card_text')->multiline(2)->max(200),
                Field::lines('card_items')->max(60)->limit(5),
            ])->description(__('admin.sections.service_card_description')),
            Section::make(__('admin.sections.service_steps'), [
                Field::translatable('steps_title')->max(120),
                Field::list('steps')->of(self::sub('title'), self::sub('text')->multiline(2)->max(400))->limit(10),
            ]),
            Section::make(__('admin.sections.service_formats'), [
                Field::translatable('formats_eyebrow')->max(60),
                Field::translatable('formats_title')->max(120),
                Field::translatable('formats_lead')->multiline(2)->max(300),
                Field::list('formats')->of(
                    Field::pick('icon', SiteIcon::class)->label(__('admin.fields.icon')),
                    self::sub('name'),
                    self::sub('text')->multiline(2)->max(200),
                )->limit(8),
            ]),
            Section::make(__('admin.sections.service_problems'), [
                Field::list('problems')->of(self::sub('problem')->multiline(2), self::sub('title'), self::sub('text')->multiline(2)->max(300))->limit(6),
            ]),
            Section::make(__('admin.sections.service_stages'), [
                Field::list('stages')->of(self::sub('title'), self::sub('time'), self::sub('points')->multiline(4)->max(600))->limit(6),
            ])->description(__('admin.sections.service_stages_description')),
            Section::make(__('admin.sections.service_reasons'), [
                Field::list('reasons')->of(
                    Field::pick('icon', SiteIcon::class)->label(__('admin.fields.icon')),
                    self::sub('title'),
                    self::sub('text')->multiline(2)->max(300),
                )->limit(5),
            ])->description(__('admin.sections.service_reasons_description')),
            Section::make(__('admin.sections.service_cases'), [
                Field::multiple('cases')->options(CaseStudyResource::caseOptions(...))->limit(3),
                Field::select('case_study_id')->options(CaseStudyResource::caseOptions(...)),
            ]),
            Section::make(__('admin.sections.faq'), [Field::faqs()])->description(__('admin.sections.faq_description')),
            Section::make(__('admin.sections.form'), [Field::translatable('field_placeholder')->max(80)]),
            self::addressSection(),
            self::seoSection('name', 'lead'),
            self::publishingSection(Field::number('position')->min(0)->max(999)),
            Section::make(__('admin.sections.look'), [
                Field::pick('tint', Tint::class)->required(),
                Field::pick('icon', ServiceIcon::class)->required(),
                Field::pick('visual', ServiceVisual::class)->wide()->required(),
                Field::pick('memoji', Memoji::class),
            ])->aside(),
            self::reviewSection(),
        ];
    }

    public static function query(): Builder
    {
        return Service::query()->select([...self::statusSelect(), 'name', 'tint', 'position']);
    }

    public static function columns(): array
    {
        return [
            Column::make('name', __('admin.fields.name'))->primary()->searchable()->sortable(),
            Column::make('tint', __('admin.fields.tint'))->visibleFrom('48rem'),
            Column::make('position', __('admin.fields.position'))->number()->sortable()->alignEnd(),
            ...self::statusColumns(),
        ];
    }

    public static function defaultSort(): string
    {
        return 'position';
    }

    public static function row(Model $record): array
    {
        return [
            ...self::statusValues($record),
            'name' => self::title($record) ?: '—',
            'tint' => $record->tint->label(),
            'position' => $record->position,
        ];
    }

    /** @return array<string, string> */
    public static function serviceOptions(): array
    {
        return Service::query()->ordered()->get(['id', 'name', 'position'])
            ->mapWithKeys(static fn (Service $service): array => [(string) $service->getKey() => $service->tr('name', Locales::default()) ?? ''])
            ->all();
    }

    /** Un câmp tradus al unui rând de listă, cu eticheta comună (admin.page_fields). */
    private static function sub(string $name): Field
    {
        return Field::translatable($name)->max(160)->label(__('admin.page_fields.'.$name));
    }
}
