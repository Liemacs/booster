{{--
    Data table — the view of an App\Dashboard\Tables\DataTable: tabs with
    counts, toolbar (search, filters, columns), chips of the active filters,
    the table (cards on narrow screens), empty states, pages, and the bulk
    bar once rows are selected.

    The default view of a DataTable is just
        <x-tables.data-table :$table />
    A table's own view ($view) can add to it — a drawer for the rows, a
    button next to the search — and change the empty state:
        <x-tables.data-table :$table>
            <x-slot:actions><x-ui.button icon="user-plus">Invite</x-ui.button></x-slot:actions>
            <x-slot:empty><x-ui.button icon="user-plus">Invite the first user</x-ui.button></x-slot:empty>
            <x-overlays.drawer name="user" …>…</x-overlays.drawer>
        </x-tables.data-table>

    Slots: actions (toolbar, at the end), empty (actions of the "no rows yet"
    state), default (anything else inside the component: drawers, modals).
--}}
@props([
    'table',
])

@php
    $titleColumn = $table->titleColumn();
    $default = $table->defaultAction();
    $hasActions = $table->rowActions !== [];
    $hasMenu = collect($table->rowActions)->contains(fn ($action) => ! $action->inline);
    $filtering = 'search, filters, sortBy, perPage, gotoPage, previousPage, nextPage, removeFilter, resetFilters, runBulkAction';
    $shown = collect($table->columns)->filter(fn ($column) => $column->toggleable)->mapWithKeys(fn ($column) => [$column->name => ! $column->hidden]);
    // No rows at all: nothing to search, filter or show — only the empty state and the toolbar's own actions.
    $bare = $table->empty === 'none';
@endphp

<div x-data="dataTable" id="{{ $table->id }}"
     data-page-keys="{{ json_encode($table->pageKeys()) }}" data-total="{{ $table->rows->total() }}"
     data-columns="{{ $shown->toJson() }}" data-storage="{{ $table->storageKey }}"
     data-layouts="{{ json_encode($table->layouts) }}" data-layout="{{ $table->layouts[0] }}" x-bind:data-layout="layout"
     {{ $attributes->class('@container/table min-w-0 space-y-4') }}>
    {{-- Hidden columns: one rule per column, applied without a request. --}}
    <style x-text="columnStyle"></style>
    @php
        // Columns that step aside in a narrow table: between the cards (below 40rem) and their width.
        $narrow = collect($table->columns)
            ->filter(fn ($column) => $column->visibleFrom)
            ->map(fn ($column) => '@container (40rem <= width < '.$column->visibleFrom.') { #'.$table->id.' [data-column="'.preg_replace('/[^\w-]/', '', $column->name).'"] { display: none } }')
            ->implode("\n");
    @endphp
    @if ($narrow !== '')
        <style>{!! $narrow !!}</style>
    @endif

    @unless ($bare)
        @foreach ($table->tabs as $entry)
            <x-navigation.tabs variant="pills" :label="$entry['filter']->label" wire:model.live="filters.{{ $entry['filter']->name }}" :tabs="$entry['tabs']" />
        @endforeach
    @endunless

    @if (! $bare || isset($actions))
        <div class="flex flex-wrap items-center gap-2">
            @if ($table->searchable && ! $bare)
                <x-forms.search wire:model.live.debounce.300ms="search" :placeholder="$table->searchPlaceholder ?? __('dashboard.tables.search')"
                                class="w-full @lg/table:w-64" />
            @endif
            @unless ($bare)
                @foreach ($table->filters as $entry)
                    @include($entry['filter']->view(), ['filter' => $entry['filter'], 'value' => $entry['value']])
                @endforeach
            @endunless
            <div class="ms-auto flex max-w-full flex-wrap items-center justify-end gap-2">
                @if (! $bare && count($table->layouts) > 1)
                    {{-- List or cards side by side: the browser's switch (it survives the table's own updates). --}}
                    <div wire:ignore data-layout-switch>
                        <x-micro.segmented :label="__('dashboard.tables.layout')" label-hidden size="sm" :value="$table->layouts[0]" :name="$table->id.'-layout'"
                                           x-on:change="setLayout($event.target.value)" :options="collect($table->layouts)->mapWithKeys(fn ($layout) => [$layout => [
                                               'label' => __('dashboard.tables.layouts.'.$layout), 'icon' => $layout === 'grid' ? 'grid' : 'list', 'icon-only' => true,
                                           ]])->all()" />
                    </div>
                @endif
                @unless ($bare)
                    <x-tables.column-toggle :columns="$table->columns" />
                @endunless
                {{ $actions ?? '' }}
            </div>
        </div>
    @endif

    @if ($table->hasActiveFilters())
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($table->chips as $chip)
                <span class="inline-flex h-7 items-center gap-1 rounded-full border bg-card ps-3 pe-1 text-xs">
                    {{ $chip['text'] }}
                    <button type="button" wire:click="removeFilter({{ \Illuminate\Support\Js::from($chip['filter']) }}, {{ \Illuminate\Support\Js::from($chip['chip']) }})"
                            aria-label="{{ __('dashboard.tables.remove_filter', ['filter' => $chip['text']]) }}"
                            class="grid size-5 place-items-center rounded-full text-muted-foreground transition-colors duration-fast hover:bg-subtle hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </span>
            @endforeach
            <x-ui.button variant="link" size="sm" wire:click="resetFilters">{{ __('dashboard.tables.reset_filters') }}</x-ui.button>
        </div>
    @endif

    @if ($table->empty === null)
        {{-- One "…" menu for all rows (tables/row-menu.js), not one per row. --}}
        <div @if ($hasMenu) x-data="rowMenu" data-placement="bottom-end" data-offset="6" x-id="['overlay-trigger', 'overlay-panel']" x-on:keydown.escape="escape($event)" @endif class="relative">
        {{-- A slow answer: a line runs along the table's top edge (the rows dim, tbody is aria-busy). --}}
        <div wire:loading.delay.short.block wire:target="{{ $filtering }}" aria-hidden="true"
             class="pointer-events-none absolute inset-x-3 top-0 z-2 hidden h-0.5 overflow-hidden rounded-full">
            <div data-motion-keep class="h-full w-1/3 rounded-full bg-primary animate-indeterminate motion-reduce:w-full motion-reduce:animate-pulse-soft"></div>
        </div>
        <x-tables.table :label="$table->label" :variant="$table->variant" :mobile="$table->mobile"
                        @class(['rounded-lg border bg-card' => $table->variant === 'lines'])
                        :body-attributes="['wire:loading.delay.short.class' => 'opacity-60', 'wire:loading.attr' => 'aria-busy', 'wire:target' => $filtering]">
            <x-slot:head>
                @if ($table->selectable())
                    <th scope="col" data-cell="select">
                        <label class="inline-flex items-center gap-2">
                            @include('partials.tables.checkbox', ['bind' => 'pageCheckbox', 'label' => __('dashboard.tables.select_page')])
                            <span class="table-card-only text-xs font-normal text-muted-foreground">{{ __('dashboard.tables.select_page_short') }}</span>
                        </label>
                    </th>
                @endif
                @foreach ($table->columns as $column)
                    <x-tables.th :column="$column->name" :sortable="$column->sortable" :align="$column->align" :title="$column === $titleColumn"
                                 :direction="$table->sortColumn === $column->name ? $table->sortDirection : null"
                                 wire:click="sortBy({{ \Illuminate\Support\Js::from($column->name) }})" :class="$column->class">
                        {{ $column->label }}
                    </x-tables.th>
                @endforeach
                @if ($hasActions)
                    <th scope="col" data-cell="actions"><span class="sr-only">{{ __('dashboard.tables.actions') }}</span></th>
                @endif
            </x-slot:head>

            @foreach ($table->rows as $row)
                @php
                    $key = $table->key($row);
                    $title = $titleColumn?->textFor($row) ?? $key;
                    $rowActions = $table->actionsFor($row);
                    $open = $default && $default->isVisibleFor($row) ? ['data-row-open' => true] + $table->actionAttributes($default, $row) : null;
                    $busy = collect($rowActions)->filter->runsOnServer()->map(fn ($action) => $table->call($action, $key))->implode(', ');
                @endphp
                <tr wire:key="row-{{ $key }}" data-key="{{ $key }}" x-bind="row" @if ($open) data-clickable @endif
                    @if ($busy !== '') wire:loading.class="opacity-50" wire:target="{{ $busy }}" @endif>
                    @if ($table->selectable())
                        <td data-cell="select">
                            @include('partials.tables.checkbox', ['bind' => 'rowCheckbox', 'key' => $key, 'label' => __('dashboard.tables.select_row', ['row' => $title])])
                        </td>
                    @endif
                    @foreach ($table->columns as $column)
                        <td data-column="{{ $column->name }}" data-label="{{ $column->label }}"
                            @if ($column === $titleColumn) data-title @endif
                            @if ($column->align === 'end') data-align="end" @endif
                            @if ($column->class) class="{{ $column->class }}" @endif>
                            @include('partials.tables.cell', ['column' => $column, 'row' => $row, 'open' => $column === $titleColumn ? $open : null])
                        </td>
                    @endforeach
                    @if ($hasActions)
                        <td data-cell="actions">
                            @include('partials.tables.row-actions', ['table' => $table, 'row' => $row, 'actions' => $rowActions, 'title' => $title])
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-tables.table>
        @if ($hasMenu)
            @include('partials.tables.row-menu', ['actions' => $table->rowActions])
        @endif
        </div>

        <x-navigation.pagination :paginator="$table->rows" wire:model.live="perPage" :per-page-options="$table->perPageOptions" scroll-to="#{{ $table->id }}" />
    @elseif ($table->empty === 'filtered')
        <x-feedback.empty-state icon="search" variant="plain" :title="__('dashboard.tables.no_results')"
                                :description="$table->search !== '' ? __('dashboard.tables.no_results_for', ['search' => $table->search]) : __('dashboard.tables.no_results_filters')">
            <x-ui.button variant="outline" size="sm" wire:click="resetFilters">{{ __('dashboard.tables.reset_filters') }}</x-ui.button>
        </x-feedback.empty-state>
    @else
        <x-feedback.empty-state :icon="$table->emptyState['icon']" :title="$table->emptyState['title']" :description="$table->emptyState['description']">
            {{ $empty ?? '' }}
        </x-feedback.empty-state>
    @endif

    @if ($table->selectable())
        <x-tables.bulk-bar :actions="$table->bulkActions" :total="$table->rows->total()" />
    @endif

    {{ $slot }}
</div>
