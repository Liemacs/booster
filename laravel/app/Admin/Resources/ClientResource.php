<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Admin\Fields\Swatch;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Models\Client;
use App\Site\ClientLogos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;

/** Clienții din banda „Afaceri care ne-au ales". */
final class ClientResource extends Resource
{
    public static function key(): string
    {
        return 'clients';
    }

    public static function model(): string
    {
        return Client::class;
    }

    public static function icon(): string
    {
        return 'users';
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.content'), [
                Field::text('name')->required()->max(80),
                Field::pick('logo')->options(ClientLogos::options(...))->wide()
                    ->swatches(static fn (string $file): ?Swatch => ($path = ClientLogos::path($file)) ? Swatch::image(Vite::asset($path)) : null),
                Field::image('logo_image_id')->preset('logo'),
                Field::text('scale')->rules('numeric', 'between:0.5,2'),
            ])->description(__('admin.sections.client_description')),
            Section::make(__('admin.sections.publishing'), [
                Field::toggle('is_published'),
                Field::number('position')->min(0)->max(999),
            ])->aside(),
        ];
    }

    public static function query(): Builder
    {
        return Client::query()->select(['id', 'name', 'logo', 'position', 'is_published', 'updated_at']);
    }

    public static function columns(): array
    {
        return [
            Column::make('name', __('admin.fields.name'))->primary()->searchable()->sortable(),
            Column::make('position', __('admin.fields.position'))->number()->sortable()->alignEnd(),
            Column::make('status', __('admin.columns.status'))->status(),
            Column::make('updated_at', __('admin.columns.updated'))->date()->sortable()->visibleFrom('56rem'),
        ];
    }

    public static function filters(): array
    {
        return [SelectFilter::make('is_published', __('admin.columns.status'))->options(PublishedResource::publishedOptions())];
    }

    public static function defaultSort(): string
    {
        return 'position';
    }

    public static function row(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'name' => $record->name,
            'position' => $record->position,
            'status' => $record->is_published ? 'published' : 'draft',
            'updated_at' => $record->updated_at,
        ];
    }

    public static function title(Model $record): string
    {
        return $record->name;
    }
}
