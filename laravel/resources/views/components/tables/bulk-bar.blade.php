{{--
    Bulk bar — appears once rows are selected and stays at the bottom of the
    screen while the table is in view: how many are selected, "select all
    results", the actions and a way out. Lives inside <x-tables.data-table>
    (its selection is the table's Alpine state).

    <x-tables.bulk-bar :actions="$table->bulkActions" :total="$table->rows->total()" />
--}}
@props([
    'actions' => [],
    'total' => 0,
])

<div x-show="hasSelection" x-cloak role="region" aria-label="{{ __('dashboard.tables.bulk_actions') }}"
     x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="translate-y-3 opacity-0"
     x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="translate-y-3 opacity-0"
     data-text-selected="{{ __('dashboard.tables.selected') }}"
     data-text-select-all="{{ __('dashboard.tables.select_all_results', ['count' => ':count']) }}"
     data-text-all-selected="{{ __('dashboard.tables.all_results_selected', ['count' => ':count']) }}"
     {{ $attributes->class('sticky bottom-4 z-(--z-sticky) mx-auto flex w-fit max-w-full flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border bg-popover py-2 ps-4 pe-2 text-sm text-popover-foreground shadow-lg') }}>
    <p class="font-medium tabular-nums" aria-live="polite" x-text="selectedText"></p>
    @if ($total > 0)
        <button type="button" x-show="canSelectAll" x-on:click="selectAll" x-text="selectAllText"
                class="rounded-xs text-primary-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-ring"></button>
    @endif

    <span aria-hidden="true" class="hidden h-5 w-px bg-border sm:block"></span>

    <div class="flex flex-wrap items-center gap-1">
        @foreach ($actions as $action)
            <x-ui.button size="sm" :variant="$action->tone === 'danger' ? 'danger' : 'ghost'" :icon="$action->icon" loading="runBulkAction"
                         data-action="{{ $action->name }}" x-on:click="runBulk($el.dataset.action)">
                {{ $action->label }}
            </x-ui.button>
        @endforeach
        <x-ui.icon-button icon="x" :label="__('dashboard.tables.clear_selection')" size="sm" x-on:click="clearSelection" />
    </div>
</div>
