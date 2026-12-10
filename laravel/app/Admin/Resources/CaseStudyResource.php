<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Enums\Memoji;
use App\Models\CaseStudy;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Studiile de caz: cardurile lor și pagina cu cifrele, contextul, ce s-a făcut și citatul clientului. */
final class CaseStudyResource extends PublishedResource
{
    public static function key(): string
    {
        return 'cases';
    }

    public static function model(): string
    {
        return CaseStudy::class;
    }

    public static function icon(): string
    {
        return 'star';
    }

    protected static function nameAttribute(): string
    {
        return 'summary';
    }

    public static function title(Model $record): string
    {
        return (string) $record->client;
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.content'), [
                Field::text('client')->required()->max(80),
                Field::text('badge')->required()->max(4),
                Field::translatable('industry')->max(80),
                Field::translatable('market')->max(80),
                Field::translatable('group_name')->max(80),
                Field::number('group_position')->min(0)->max(99),
                Field::translatable('channels')->max(120),
                Field::translatable('summary')->required()->max(160),
                Field::translatable('card_meta')->max(120),
            ])->description(__('admin.sections.case_cards_description')),
            Section::make(__('admin.sections.case_hero'), [
                Field::translatable('headline')->multiline(2)->max(200),
                Field::translatable('lead')->multiline(3)->max(400),
                Field::text('website')->as('url')->max(255)->placeholder('https://…'),
                Field::list('figures')->of(self::sub('value')->max(60), self::sub('label')->max(120), Field::toggle('is_text')->label(__('admin.fields.is_text')))->limit(4),
            ]),
            Section::make(__('admin.sections.case_feature'), [
                Field::translatable('feature_label')->max(80),
                Field::list('feature_stats')->of(self::sub('value')->max(40), self::sub('label')->max(80))->limit(3),
            ])->description(__('admin.sections.case_feature_description')),
            Section::make(__('admin.sections.case_context'), [
                Field::translatable('context_title')->max(160),
                Field::translatable('context')->rich('basic'),
            ]),
            Section::make(__('admin.sections.case_work'), [
                Field::translatable('work_title')->max(160),
                Field::list('work')->of(self::sub('title'), self::sub('text')->multiline(2)->max(300))->limit(12),
            ]),
            Section::make(__('admin.sections.case_numbers'), [
                Field::translatable('numbers_title')->max(160),
                Field::translatable('numbers_note')->multiline(2)->max(300),
                Field::lines('numbers_columns')->max(40)->limit(3),
                Field::list('numbers')->of(self::sub('label'), self::sub('first')->max(80), self::sub('second')->max(80), self::sub('third')->max(80))->limit(12),
            ])->description(__('admin.sections.case_numbers_description')),
            Section::make(__('admin.sections.case_voice'), [
                Field::translatable('quote')->multiline(3)->max(600),
                Field::text('quote_author')->max(120),
                Field::translatable('quote_role')->max(120),
            ]),
            Section::make(__('admin.sections.case_next'), [Field::lines('next')->max(200)->limit(8)]),
            self::addressSection(),
            self::seoSection('headline', 'lead'),
            self::publishingSection(
                Field::toggle('is_featured')->hint(__('admin.hints.case_featured')),
                Field::number('position')->min(0)->max(999),
            ),
            Section::make(__('admin.sections.images'), [
                Field::image('card_image_id')->preset('card'),
                Field::image('photo_image_id')->preset('card'),
                Field::image('hero_image_id'),
                Field::pick('memoji', Memoji::class),
                Field::text('tilt')->rules('numeric', 'between:-45,45'),
            ])->aside(),
            self::reviewSection(),
        ];
    }

    public static function query(): Builder
    {
        return CaseStudy::query()->select([...self::statusSelect(), 'client', 'summary', 'industry', 'is_featured', 'position']);
    }

    public static function columns(): array
    {
        return [
            Column::make('client', __('admin.fields.client'))->primary()->searchable()->sortable(),
            Column::make('summary', __('admin.fields.summary'))->searchable()->visibleFrom('60rem'),
            Column::make('industry', __('admin.fields.industry'))->visibleFrom('48rem'),
            Column::make('is_featured', __('admin.fields.is_featured'))->boolean()->hidden(),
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
        $locale = Locales::default();

        return [
            ...self::statusValues($record),
            'client' => $record->client,
            'summary' => $record->tr('summary', $locale) ?? '—',
            'industry' => $record->tr('industry', $locale) ?? '—',
            'is_featured' => $record->is_featured,
            'position' => $record->position,
        ];
    }

    /** @return array<string, string> */
    public static function caseOptions(): array
    {
        return CaseStudy::query()->ordered()->get(['id', 'client', 'position'])->pluck('client', 'id')
            ->mapWithKeys(static fn (string $client, int $id): array => [(string) $id => $client])
            ->all();
    }

    private static function sub(string $name): Field
    {
        return Field::translatable($name)->max(160)->label(__('admin.page_fields.'.$name));
    }
}
