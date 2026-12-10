<?php

namespace App\Dashboard\Tables;

use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\Filters\Filter;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Js;

/**
 * Everything <x-tables.data-table> needs to draw one render of a
 * DataTable, computed by the component (the view has no queries).
 */
final class TableView
{
    /**
     * @param  list<Column>  $columns
     * @param  list<array{filter: Filter, value: mixed}>  $filters  toolbar filters
     * @param  list<array{filter: Filter, tabs: array<string, array>}>  $tabs  filters shown as tabs with counts
     * @param  list<array{filter: string, chip: string, text: string}>  $chips  active filters
     * @param  list<BulkAction>  $bulkActions
     * @param  list<RowAction>  $rowActions
     * @param  array{icon: string, title: string, description: ?string}  $emptyState
     * @param  list<string>  $layouts  list | grid, the first one by default (more than one: a switch above the table)
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $storageKey,
        public readonly string $variant,
        public readonly string $mobile,
        public readonly array $columns,
        public readonly bool $searchable,
        public readonly ?string $searchPlaceholder,
        public readonly string $search,
        public readonly array $filters,
        public readonly array $tabs,
        public readonly array $chips,
        public readonly ?string $sortColumn,
        public readonly ?string $sortDirection,
        public readonly LengthAwarePaginator $rows,
        public readonly Closure $keyOf,
        public readonly array $bulkActions,
        public readonly array $rowActions,
        public readonly ?string $empty,
        public readonly array $emptyState,
        public readonly array $perPageOptions,
        public readonly array $layouts = ['list'],
    ) {}

    public function key(mixed $row): string
    {
        return ($this->keyOf)($row);
    }

    /** @return list<string> */
    public function pageKeys(): array
    {
        return $this->rows->getCollection()->map(fn ($row) => $this->key($row))->all();
    }

    public function selectable(): bool
    {
        return $this->bulkActions !== [];
    }

    public function defaultAction(): ?RowAction
    {
        return collect($this->rowActions)->first(fn (RowAction $action) => $action->isDefault);
    }

    /** @return list<RowAction> */
    public function actionsFor(mixed $row): array
    {
        return array_values(array_filter($this->rowActions, fn (RowAction $action) => $action->isVisibleFor($row)));
    }

    /** Attributes of a link or button that runs a row action on this row. @return array<string, mixed> */
    public function actionAttributes(RowAction $action, mixed $row): array
    {
        $key = $this->key($row);

        return match ($action->kind()) {
            'drawer' => ['data-open-overlay' => $action->drawer, 'data-overlay-value' => $key],
            'link' => ['href' => $action->hrefFor($row)],
            default => ['wire:click' => $this->call($action, $key)],
        };
    }

    /** runRowAction('archive', '12') — also the wire:target of the row's busy state. */
    public function call(RowAction $action, string $key): string
    {
        return 'runRowAction('.Js::from($action->name).', '.Js::from($key).')';
    }

    /** @return list<string> */
    public function hiddenByDefault(): array
    {
        return collect($this->columns)->filter(fn (Column $column) => $column->hidden)->map->name->values()->all();
    }

    /** The first primary column: the row's title. */
    public function titleColumn(): ?Column
    {
        return collect($this->columns)->first(fn (Column $column) => $column->primary);
    }

    public function hasActiveFilters(): bool
    {
        return $this->chips !== [] || $this->search !== '';
    }
}
