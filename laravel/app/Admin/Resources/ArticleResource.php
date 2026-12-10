<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Articolele din blog. */
final class ArticleResource extends PublishedResource
{
    public static function key(): string
    {
        return 'articles';
    }

    public static function model(): string
    {
        return Article::class;
    }

    protected static function nameAttribute(): string
    {
        return 'title';
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.content'), [
                Field::translatable('title')->required()->max(160),
                Field::translatable('excerpt')->multiline(2)->max(300),
            ]),
            Section::make(__('admin.sections.body'), [
                Field::translatable('body')->rich('full')->hint(__('admin.hints.article_body')),
            ]),
            Section::make(__('admin.sections.article_case'), [
                Field::select('case_study_id')->options(CaseStudyResource::caseOptions(...)),
                Field::translatable('case_title')->max(120),
                Field::translatable('case_text')->multiline(3)->max(600),
                Field::list('case_stats')->of(
                    Field::translatable('value')->max(40)->label(__('admin.page_fields.value')),
                    Field::translatable('label')->max(120)->label(__('admin.page_fields.label')),
                )->limit(3),
            ])->description(__('admin.sections.article_case_description')),
            Section::make(__('admin.sections.article_checklist'), [
                Field::translatable('checklist_title')->max(120),
                Field::lines('checklist')->max(200)->limit(10),
            ]),
            Section::make(__('admin.sections.article_closing'), [
                Field::translatable('closing')->rich('full')->label(__('admin.sections.article_closing')),
            ]),
            self::addressSection(),
            Section::make(__('admin.sections.related'), [
                Field::multiple('related')->options(fn (): array => self::articleOptions($record))->limit(3),
            ]),
            self::seoSection('title', 'excerpt'),
            self::publishingSection(
                Field::toggle('is_featured')->hint(__('admin.hints.article_featured')),
                Field::date('published_at'),
                Field::select('article_category_id')->options(self::categoryOptions(...)),
                Field::number('minutes')->min(1)->max(60),
            ),
            Section::make(__('admin.sections.images'), [
                Field::image('cover_image_id'),
            ])->aside(),
            self::reviewSection(),
        ];
    }

    public static function query(): Builder
    {
        return Article::query()
            ->select([...self::statusSelect(), 'article_category_id', 'title', 'body', 'published_at'])
            ->with('category:id,name');
    }

    public static function columns(): array
    {
        return [
            Column::make('title', __('admin.fields.title'))->primary()->searchable()->sortable(),
            Column::make('category', __('admin.fields.article_category_id'))->sortable('article_category_id')->visibleFrom('48rem'),
            Column::make('published_at', __('admin.fields.published_at'))->date(relative: false)->sortable(),
            ...self::statusColumns(),
        ];
    }

    public static function filters(): array
    {
        return [
            SelectFilter::make('article_category_id', __('admin.fields.article_category_id'))->options(self::categoryOptions()),
            ...parent::filters(),
        ];
    }

    public static function defaultSort(): string
    {
        return '-updated_at';
    }

    public static function row(Model $record): array
    {
        $locale = Locales::default();

        return [
            ...self::statusValues($record),
            'title' => $record->tr('title', $locale) ?? '—',
            'category' => $record->category?->tr('name', $locale) ?? '—',
            'published_at' => $record->published_at,
            // Un articol fără text nu are pagină pe site, deci nici link spre ea.
            'public_path' => $record->is_published && $record->hasPage($locale) ? $record->publicPath($locale) : null,
        ];
    }

    public static function publicPath(Model $record): ?string
    {
        return $record->hasPage(Locales::default()) ? $record->publicPath(Locales::default()) : null;
    }

    public static function values(Model $record): array
    {
        return [...parent::values($record), 'published_at' => $record->published_at?->toDateString()];
    }

    public static function save(Model $record, array $values): Model
    {
        // Data aleasă în formular este o zi; se păstrează ca moment (începutul zilei).
        $values['published_at'] = filled($values['published_at'] ?? null) ? Carbon::parse($values['published_at'])->startOfDay() : null;

        if (! $record->exists) {
            $record->forceFill(['author_id' => auth()->id()]);
        }

        return parent::save($record, $values);
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return ArticleCategory::query()->orderBy('position')->get(['id', 'name'])
            ->mapWithKeys(static fn (ArticleCategory $category): array => [(string) $category->getKey() => $category->tr('name', Locales::default()) ?? ''])
            ->all();
    }

    /** @return array<string, string> */
    private static function articleOptions(?Model $except): array
    {
        return Article::query()->select(['id', 'title'])->latest('updated_at')
            ->when($except?->exists, fn (Builder $query) => $query->whereKeyNot($except->getKey()))
            ->limit(200)->get()
            ->mapWithKeys(static fn (Article $article): array => [(string) $article->getKey() => $article->tr('title', Locales::default()) ?? ''])
            ->all();
    }
}
