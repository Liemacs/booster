<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Enums\MediaStatus;
use App\Enums\Permission;
use App\Media\MediaLibrary;
use App\Models\Media;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Biblioteca de imagini. Imaginile se încarcă din formularele care le
 * folosesc (vin, articol, pagină…); aici se văd toate, li se schimbă
 * textul alternativ și se șterg cele nefolosite.
 */
final class MediaResource extends Resource
{
    public static function key(): string
    {
        return 'media';
    }

    public static function model(): string
    {
        return Media::class;
    }

    public static function icon(): string
    {
        return 'image';
    }

    public static function permission(): Permission
    {
        return Permission::ManageMedia;
    }

    public static function creatable(): bool
    {
        return false;
    }

    public static function sections(?Model $record): array
    {
        return [
            Section::make(__('admin.sections.image_texts'), [
                Field::translatable('alt')->required()->max(200),
                Field::translatable('caption')->max(300),
            ])->description(__('admin.sections.image_texts_description')),
        ];
    }

    public static function query(): Builder
    {
        return Media::query()->select(['id', 'basename', 'mime', 'width', 'height', 'size', 'has_alpha', 'alt', 'preset', 'status', 'variants', 'created_at']);
    }

    public static function columns(): array
    {
        return [
            Column::make('preview', __('admin.columns.image'))->view('admin.cells.thumbnail')->toggleable(false),
            Column::make('alt', __('admin.fields.alt'))->primary()->searchable()->sortable(),
            Column::make('basename', __('admin.columns.file'))->searchable()->hidden(),
            Column::make('dimensions', __('admin.columns.dimensions'))->visibleFrom('48rem'),
            Column::make('preset', __('admin.columns.preset'))->badge([], self::presetOptions())->visibleFrom('56rem'),
            Column::make('status', __('admin.columns.status'))->badge(['ready' => 'success', 'pending' => 'warning', 'failed' => 'danger'], self::statusOptions()),
            Column::make('created_at', __('admin.columns.created'))->date()->sortable()->visibleFrom('56rem'),
        ];
    }

    public static function expressions(): array
    {
        return ['alt' => ['alt->'.Locales::default(), 'alt->en']];
    }

    public static function filters(): array
    {
        return [
            SelectFilter::make('preset', __('admin.columns.preset'))->options(self::presetOptions()),
            SelectFilter::make('status', __('admin.columns.status'))->options(self::statusOptions()),
        ];
    }

    public static function defaultSort(): string
    {
        return '-created_at';
    }

    public static function row(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'preview' => $record->isReady() ? $record->fallbackUrl(160) : null,
            'alt' => $record->tr('alt', Locales::default()) ?? '—',
            'basename' => $record->basename,
            'dimensions' => $record->width.' × '.$record->height,
            'preset' => $record->preset,
            'status' => $record->status->value,
            'created_at' => $record->created_at,
        ];
    }

    public static function title(Model $record): string
    {
        return $record->tr('alt', Locales::default()) ?? $record->basename;
    }

    public static function deletionBlocker(Model $record): ?string
    {
        $uses = app(MediaLibrary::class)->usages($record);

        return $uses === [] ? null : __('admin.resources.media.in_use', ['where' => implode(', ', array_slice($uses, 0, 3))]);
    }

    public static function delete(Model $record): void
    {
        app(MediaLibrary::class)->delete($record);
    }

    /** @return array<string, string> */
    private static function presetOptions(): array
    {
        return collect(array_keys(config('media.presets')))->mapWithKeys(static fn (string $preset): array => [$preset => __('admin.media_presets.'.$preset)])->all();
    }

    /** @return array<string, string> */
    private static function statusOptions(): array
    {
        return collect(MediaStatus::cases())->mapWithKeys(static fn (MediaStatus $status): array => [$status->value => __('admin.media_status.'.$status->value)])->all();
    }
}
