<?php

namespace App\Dashboard\Tables;

use App\Dashboard\Concerns\ConfirmsActions;
use App\Dashboard\Concerns\InteractsWithFocus;
use App\Dashboard\Support\Format;
use App\Dashboard\Tables\Actions\Action;
use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\Filters\Filter;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Dashboard\Tables\Sources\TableSource;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use ReflectionProperty;

/**
 * A data table as a Livewire component: describe it, the framework draws
 * it — search, filters (tabs with counts, selects, checkbox menus, date
 * ranges) with removable chips, sortable headers, pages and rows per page,
 * hidden columns, selection with bulk actions, row actions, empty and
 * loading states, cards on phones. Search, filters, order and page live in
 * the address bar; every value from it is checked against what the table
 * declares.
 *
 *   class UsersTable extends DataTable
 *   {
 *       protected function source(): TableSource { return CollectionSource::make($this->users); }
 *       protected function columns(): array { return [Column::make('name')->user()->sortable()->searchable()->primary(), …]; }
 *       protected function filters(): array { return [SelectFilter::make('status')->statuses([…])->tabs(), …]; }
 *       protected function bulkActions(): array { return [BulkAction::make('activate')->action(fn ($ids) => …)]; }
 *       protected function rowActions(): array { return [RowAction::make('edit')->drawer('user')->default()]; }
 *   }
 *
 * Optional: defaultSort() ("name", "-created_at"), perPageOptions(),
 * label(), emptyState(), layouts() (['list', 'grid']: the rows also as
 * cards side by side, switched above the table — in the browser, and
 * remembered there), $variant (lines | bands), $mobile (cards | scroll),
 * $urlPrefix (two tables on one page), $view (a view of your own that
 * wraps <x-tables.data-table :$table> — to add a drawer, for example).
 *
 * Selecting rows happens in the browser (no request); the keys reach the
 * server only with the action.
 */
abstract class DataTable extends Component
{
    use ConfirmsActions, InteractsWithFocus, WithPagination;

    public string $search = '';

    /** "name" (ascending) or "-name" (descending); empty = defaultSort(). */
    public string $sort = '';

    /** @var array<string, mixed> filter name => value */
    public array $filters = [];

    public int $perPage = 25;

    /** Prefix of the URL keys, when two tables share a page ("team_" → ?team_q=…). */
    protected string $urlPrefix = '';

    /** lines (separators) | bands (rounded rows on a quiet background) */
    protected string $variant = 'lines';

    /** Narrow screens and containers: cards | scroll (sideways, the title column stays) */
    protected string $mobile = 'cards';

    protected string $view = 'tables.default';

    abstract protected function source(): TableSource;

    /** @return list<Column> */
    abstract protected function columns(): array;

    /** @return list<Filter> */
    protected function filters(): array
    {
        return [];
    }

    /** @return list<BulkAction> */
    protected function bulkActions(): array
    {
        return [];
    }

    /** @return list<RowAction> */
    protected function rowActions(): array
    {
        return [];
    }

    /** "name" or "-created_at"; empty keeps the source's own order. */
    protected function defaultSort(): string
    {
        return '';
    }

    /** @return list<string> list | grid — the first is the default; with two, a switch above the table (kept in the browser) */
    protected function layouts(): array
    {
        return ['list'];
    }

    /** @return list<int> */
    protected function perPageOptions(): array
    {
        return [10, 25, 50, 100];
    }

    /** The accessible name of the table. */
    protected function label(): string
    {
        return Str::headline(Str::beforeLast(class_basename(static::class), 'Table'));
    }

    protected function searchPlaceholder(): ?string
    {
        return null;
    }

    /** @return array{icon: string, title: string, description: ?string} shown when there are no rows at all */
    protected function emptyState(): array
    {
        return ['icon' => 'inbox', 'title' => __('dashboard.tables.empty_title'), 'description' => null];
    }

    protected function queryString(): array
    {
        $prefix = $this->urlPrefix;
        $keys = [
            'search' => ['as' => $prefix.'q', 'except' => ''],
            'sort' => ['as' => $prefix.'sort', 'except' => ''],
            'perPage' => ['as' => $prefix.'per_page', 'except' => $this->defaultPerPage()],
        ];

        // Each filter under its own name: ?status=active&role[]=admin&joined[start]=…
        foreach ($this->filterList() as $name => $filter) {
            $keys['filters.'.$name] = ['as' => $prefix.$name, 'except' => $filter->emptyValue()];
        }

        return $keys;
    }

    protected function pageName(): string
    {
        return $this->urlPrefix.'page';
    }

    public function updated(string $property): void
    {
        if (in_array(Str::before($property, '.'), ['search', 'filters', 'perPage'], true)) {
            $this->resetPage($this->pageName());
            $this->clearSelection();
        }
    }

    /** Header click: ascending → descending → back to the default order. */
    public function sortBy(string $column): void
    {
        if (! $this->sortableColumn($column)) {
            return;
        }

        [$current, $direction] = $this->sortState();

        $next = match (true) {
            $current?->name !== $column => $column,
            $direction === 'asc' => '-'.$column,
            $this->defaultSort() === '-'.$column => $column,
            default => '',
        };
        $this->sort = $next === $this->defaultSort() ? '' : $next;

        $this->resetPage($this->pageName());
    }

    /** Removes one chip: a whole filter, or one of its values. */
    public function removeFilter(string $name, string $chip = ''): void
    {
        $filter = $this->filterList()[$name] ?? null;
        if ($filter === null) {
            return;
        }

        $value = $filter->sanitize($this->filters[$name] ?? null);
        $this->filters[$name] = $filter->isActive($value) ? $filter->without($value, $chip) : $filter->emptyValue();
        $this->updated('filters');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filters = collect($this->filterList())->map->emptyValue()->all();
        $this->updated('filters');
    }

    /**
     * @param  list<string>  $keys  the selected rows (ignored with $all)
     * @param  bool  $all  every row that matches the search and the filters
     */
    public function runBulkAction(string $name, array $keys = [], bool $all = false, bool $confirmed = false): void
    {
        $action = $this->findAction($this->bulkActions(), $name);
        if (! $action?->runsOnServer()) {
            return;
        }

        $this->normalize();
        $keys = $all
            ? $this->query()->keys()
            : $this->source()->whereKeyIn(array_values(array_filter($keys, 'is_scalar')))->keys();

        if ($keys === []) {
            return;
        }

        $count = count($keys);

        if ($action->confirm !== null && ! $confirmed) {
            $this->confirmAction('runBulkAction', [$name, $all ? [] : $keys, $all, true],
                title: $action->confirmText('title', $count) ?? trans_choice('dashboard.tables.confirm_bulk', $count, ['action' => $action->label, 'count' => Format::number($count)]),
                message: $action->confirmText('message', $count),
                confirmLabel: $action->confirm['confirmLabel'] ?? $action->label,
                tone: $action->tone === 'danger' ? 'danger' : 'primary',
            );

            return;
        }

        $message = $action->run($keys);
        $this->clearSelection();
        $this->announce($message ?? trans_choice('dashboard.tables.bulk_done', $count, ['action' => $action->label, 'count' => Format::number($count)]));
    }

    public function runRowAction(string $name, string $key, bool $confirmed = false): void
    {
        $action = $this->findAction($this->rowActions(), $name);
        if (! $action?->runsOnServer()) {
            return;
        }

        $row = $this->source()->whereKeyIn([$key])->get()->first();
        if ($row === null || ! $action->isVisibleFor($row)) {
            return;
        }

        if ($action->confirm !== null && ! $confirmed) {
            $this->confirmAction('runRowAction', [$name, $key, true],
                title: $action->confirmText('title', $row) ?? __('dashboard.tables.confirm_row', ['action' => $action->label]),
                message: $action->confirmText('message', $row),
                confirmLabel: $action->confirm['confirmLabel'] ?? $action->label,
                tone: $action->tone === 'danger' ? 'danger' : 'primary',
            );

            return;
        }

        $message = $action->run($row);
        $this->announce($message ?? __('dashboard.tables.row_done', ['action' => $action->label]));
    }

    public function render()
    {
        $this->normalize();

        $source = $this->query();
        [$sortColumn, $direction] = $this->sortState();

        if ($sortColumn !== null) {
            $using = $sortColumn->sortColumn();
            $using instanceof Closure ? $using($source, $direction) : $source->orderBy($using, $direction);
        }

        $page = max(1, (int) $this->getPage($this->pageName()));
        $rows = $source->paginate($this->perPage, $page, $this->pageName());

        // A page past the end (an old link, or rows removed meanwhile): the last one.
        if ($rows->isEmpty() && $page > 1 && $rows->lastPage() < $page) {
            $this->setPage($rows->lastPage(), $this->pageName());
            $rows = $source->paginate($this->perPage, $rows->lastPage(), $this->pageName());
        }

        return view($this->view, ['table' => $this->tableView($rows, $sortColumn, $direction)]);
    }

    /** The source with the search and the filters (all but $except) applied. */
    protected function query(?string $except = null): TableSource
    {
        $source = $this->source();

        $searchable = collect($this->columns())
            ->filter(fn (Column $column) => $column->searchable)
            ->map(fn (Column $column) => $column->searchColumn ?? $column->name)
            ->values()->all();
        $source->search($this->search, $searchable);

        foreach ($this->filterList() as $name => $filter) {
            if ($name !== $except) {
                $filter->apply($source, $this->filters[$name] ?? $filter->emptyValue());
            }
        }

        return $source;
    }

    /** Only what the table declares gets through from the address bar or the browser. */
    protected function normalize(): void
    {
        $this->search = Str::limit(trim($this->search), 100, '');

        $this->filters = collect($this->filterList())
            ->map(fn (Filter $filter, string $name) => $filter->sanitize($this->filters[$name] ?? $filter->emptyValue()))
            ->all();

        if (! in_array($this->perPage, $this->perPageOptions(), true)) {
            $this->perPage = $this->defaultPerPage();
        }

        if ($this->sort !== '' && ! $this->sortableColumn(ltrim($this->sort, '-'))) {
            $this->sort = '';
        }
    }

    /** @return array{0: ?Column, 1: ?string} */
    protected function sortState(): array
    {
        $sort = $this->sort !== '' ? $this->sort : $this->defaultSort();
        $column = $sort !== '' ? $this->sortableColumn(ltrim($sort, '-')) : null;

        return $column ? [$column, str_starts_with($sort, '-') ? 'desc' : 'asc'] : [null, null];
    }

    /** Tells the browser to forget the selected rows. */
    protected function clearSelection(): void
    {
        $this->dispatch('dashboard:table-cleared', id: $this->getId());
    }

    private function tableView(LengthAwarePaginator $rows, ?Column $sortColumn, ?string $direction): TableView
    {
        $filters = $this->filterList();
        $toolbar = [];
        $tabs = [];
        $chips = [];

        foreach ($filters as $name => $filter) {
            $value = $this->filters[$name];

            if ($filter instanceof SelectFilter && $filter->tabs) {
                $tabs[] = ['filter' => $filter, 'tabs' => $this->tabsFor($filter)];

                continue;
            }

            $toolbar[] = ['filter' => $filter, 'value' => $value];

            if ($filter->isActive($value)) {
                foreach ($filter->chips($value) as $chip => $text) {
                    $chips[] = ['filter' => $name, 'chip' => (string) $chip, 'text' => $text];
                }
            }
        }

        $filtered = $this->search !== '' || collect($filters)->contains(fn (Filter $filter, string $name) => $filter->isActive($this->filters[$name]));
        $empty = match (true) {
            $rows->total() > 0 => null,
            $filtered && $this->source()->count() > 0 => 'filtered',
            default => 'none',
        };

        $source = $this->source();

        return new TableView(
            id: 'table-'.$this->getId(),
            label: $this->label(),
            storageKey: 'dashboard.table.'.Str::kebab(class_basename(static::class)),
            variant: $this->variant,
            mobile: $this->mobile,
            columns: $this->columns(),
            searchable: collect($this->columns())->contains(fn (Column $column) => $column->searchable),
            searchPlaceholder: $this->searchPlaceholder(),
            search: $this->search,
            filters: $toolbar,
            tabs: $tabs,
            chips: $chips,
            sortColumn: $sortColumn?->name,
            sortDirection: $direction,
            rows: $rows,
            keyOf: fn ($row) => $source->keyOf($row),
            bulkActions: array_values(array_filter($this->bulkActions(), fn (BulkAction $action) => $action->runsOnServer())),
            rowActions: $this->rowActions(),
            empty: $empty,
            emptyState: $this->emptyState(),
            perPageOptions: $this->perPageOptions(),
            layouts: array_values(array_intersect($this->layouts(), ['list', 'grid'])) ?: ['list'],
        );
    }

    /** @return array<string, array{label: string, badge: int|null}> */
    private function tabsFor(SelectFilter $filter): array
    {
        // Each tab counts its rows under the search and the other filters.
        $counts = $this->query(except: $filter->name)->countBy($filter->column);

        return ['' => ['label' => __('dashboard.tables.all'), 'badge' => array_sum($counts)]]
            + collect($filter->options)->map(fn (string $label, string $value) => ['label' => $label, 'badge' => $counts[$value] ?? 0])->all();
    }

    /** @return array<string, Filter> */
    private function filterList(): array
    {
        return collect($this->filters())->keyBy(fn (Filter $filter) => $filter->name)->all();
    }

    private function sortableColumn(string $name): ?Column
    {
        return collect($this->columns())->first(fn (Column $column) => $column->sortable && $column->name === $name);
    }

    /** @template T of Action  @param list<T> $actions  @return T|null */
    private function findAction(array $actions, string $name): ?Action
    {
        return collect($actions)->first(fn (Action $action) => $action->name === $name);
    }

    private function defaultPerPage(): int
    {
        $default = (new ReflectionProperty(static::class, 'perPage'))->getDefaultValue();

        return in_array($default, $this->perPageOptions(), true) ? $default : $this->perPageOptions()[0];
    }
}
