<?php

declare(strict_types=1);

namespace App\Admin\Resources;

use App\Admin\Fields\Field;
use App\Admin\Fields\Section;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;

/**
 * Ce au în comun resursele cu pagină pe site (servicii, studii de caz,
 * articole): coloanele de stare, filtrul publicat / ciornă și secțiunile
 * de publicare, adresă, SEO și traduceri ale formularului.
 */
abstract class PublishedResource extends Resource
{
    /** Atributul tradus care ține numele elementului în listă și în mesaje. */
    abstract protected static function nameAttribute(): string;

    /** @return array<string, string> */
    public static function publishedOptions(): array
    {
        return ['1' => __('dashboard.statuses.published'), '0' => __('dashboard.statuses.draft')];
    }

    public static function title(Model $record): string
    {
        return $record->tr(static::nameAttribute(), Locales::default()) ?? '';
    }

    public static function expressions(): array
    {
        $name = static::nameAttribute();

        return [$name => array_map(static fn (string $locale): string => $name.'->'.$locale, Locales::all())];
    }

    public static function filters(): array
    {
        return [SelectFilter::make('is_published', __('admin.columns.status'))->options(self::publishedOptions())];
    }

    /** @return list<Column> coloanele comune, la sfârșitul listei */
    protected static function statusColumns(): array
    {
        return [
            Column::make('status', __('admin.columns.status'))->status(),
            Column::make('review', __('admin.columns.review'))->boolean()->hidden(),
            Column::make('updated_at', __('admin.columns.updated'))->date()->sortable()->visibleFrom('56rem'),
        ];
    }

    /** @return array<string, mixed> valorile coloanelor comune */
    protected static function statusValues(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'status' => $record->is_published ? 'published' : 'draft',
            'review' => ! empty($record->review_locales),
            'updated_at' => $record->updated_at,
            'public_path' => $record->is_published ? $record->publicPath(Locales::default()) : null,
        ];
    }

    /** @return list<string> coloanele din bază de care au nevoie cele comune */
    protected static function statusSelect(): array
    {
        return ['id', ...array_map(static fn (string $locale): string => 'slug_'.$locale, Locales::all()), 'is_published', 'review_locales', 'updated_at'];
    }

    protected static function addressSection(): Section
    {
        return Section::make(__('admin.sections.address'), array_map(Field::slug(...), Locales::all()))
            ->description(__('admin.sections.address_description'));
    }

    protected static function publishingSection(Field ...$fields): Section
    {
        return Section::make(__('admin.sections.publishing'), [Field::toggle('is_published'), ...$fields])->aside();
    }
}
