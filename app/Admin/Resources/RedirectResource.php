<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Enums\Permission;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Redirecturile: cele create automat la schimbarea unui slug și cele adăugate de mână. */
final class RedirectResource extends Resource
{
    public static function key(): string
    {
        return 'redirects';
    }

    public static function model(): string
    {
        return Redirect::class;
    }

    public static function icon(): string
    {
        return 'link';
    }

    public static function permission(): Permission
    {
        return Permission::ManageSeo;
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.redirect'), [
                Field::text('from_path')->required()->max(255)->placeholder('/ro/adresa-veche')
                    ->rules('starts_with:/', Rule::unique(Redirect::class, 'from_path')->ignore($record?->getKey())),
                Field::text('to_path')->required()->max(255)->placeholder('/ro/adresa-noua')
                    ->rules('starts_with:/,https://,http://', 'different:state.from_path'),
                Field::select('status_code')->options([
                    '301' => __('admin.resources.redirects.permanent'),
                    '302' => __('admin.resources.redirects.temporary'),
                    // Pagina a fost scoasă: adresa-țintă nu se folosește (se poate scrie „/”).
                    '410' => __('admin.resources.redirects.gone'),
                ])->required(),
            ])->description(__('admin.sections.redirect_description')),
        ];
    }

    public static function query(): Builder
    {
        return Redirect::query()->select(['id', 'from_path', 'to_path', 'status_code', 'is_automatic', 'hits', 'last_hit_at', 'created_at']);
    }

    public static function columns(): array
    {
        return [
            Column::make('from_path', __('admin.fields.from_path'))->primary()->searchable()->sortable(),
            Column::make('to_path', __('admin.fields.to_path'))->searchable(),
            Column::make('status_code', __('admin.fields.status_code'))->sortable()->visibleFrom('48rem'),
            Column::make('is_automatic', __('admin.columns.automatic'))->boolean(),
            Column::make('hits', __('admin.columns.hits'))->number()->sortable()->alignEnd(),
            Column::make('last_hit_at', __('admin.columns.last_hit'))->date()->sortable()->visibleFrom('56rem'),
            Column::make('created_at', __('admin.columns.created'))->date(relative: false)->sortable()->hidden(),
        ];
    }

    public static function filters(): array
    {
        return [SelectFilter::make('is_automatic', __('admin.columns.automatic'))->options(['1' => __('admin.resources.redirects.automatic'), '0' => __('admin.resources.redirects.manual')])];
    }

    public static function defaultSort(): string
    {
        return '-created_at';
    }

    public static function row(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'from_path' => $record->from_path,
            'to_path' => $record->to_path,
            'status_code' => (string) $record->status_code,
            'is_automatic' => $record->is_automatic,
            'hits' => $record->hits,
            'last_hit_at' => $record->last_hit_at,
            'created_at' => $record->created_at,
        ];
    }

    public static function title(Model $record): string
    {
        return (string) $record->from_path;
    }

    public static function save(Model $record, array $values): Model
    {
        $values['from_path'] = Redirect::normalize((string) $values['from_path']);
        $values['status_code'] = (int) $values['status_code'];

        // Editat de mână, redirectul nu mai este „automat”.
        $values['is_automatic'] = false;

        $record->fill($values)->save();

        return $record;
    }
}
