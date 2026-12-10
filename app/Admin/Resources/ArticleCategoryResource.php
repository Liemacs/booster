<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Enums\ArticleTone;
use App\Models\ArticleCategory;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Categoriile de articole (filtrul din pagina Articole). */
final class ArticleCategoryResource extends Resource
{
    public static function key(): string
    {
        return 'article-categories';
    }

    public static function model(): string
    {
        return ArticleCategory::class;
    }

    public static function icon(): string
    {
        return 'tag';
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.content'), [
                Field::translatable('name')->required()->max(80),
                Field::pick('tone', ArticleTone::class)->required(),
                Field::number('position')->min(0)->max(999),
            ]),
            Section::make(__('admin.sections.address'), array_map(Field::slug(...), Locales::all()))
                ->description(__('admin.sections.address_description')),
        ];
    }

    public static function query(): Builder
    {
        return ArticleCategory::query()->select(['id', 'name', 'position'])->withCount('articles');
    }

    public static function columns(): array
    {
        return [
            Column::make('name', __('admin.fields.name'))->primary()->searchable()->sortable(),
            Column::make('articles_count', __('admin.columns.articles'))->number()->sortable()->alignEnd(),
            Column::make('position', __('admin.fields.position'))->number()->sortable()->alignEnd(),
        ];
    }

    public static function expressions(): array
    {
        return ['name' => ['name->'.Locales::default(), 'name->en']];
    }

    public static function defaultSort(): string
    {
        return 'position';
    }

    public static function row(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'name' => $record->tr('name', Locales::default()) ?? '—',
            'articles_count' => $record->articles_count,
            'position' => $record->position,
        ];
    }

    public static function title(Model $record): string
    {
        return $record->tr('name', Locales::default()) ?? '';
    }

    public static function deletionBlocker(Model $record): ?string
    {
        return $record->articles()->exists() ? __('admin.resources.article-categories.has_articles') : null;
    }
}
