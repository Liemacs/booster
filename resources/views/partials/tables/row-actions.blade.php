{{-- The actions of one row: inline buttons, then the "…" button of the table's shared row menu. Vars: $table, $row, $actions, $title. --}}
@php
    $inline = array_filter($actions, fn ($action) => $action->inline);
    $menu = array_filter($actions, fn ($action) => ! $action->inline);
    $links = collect($menu)->filter(fn ($action) => $action->kind() === 'link')->mapWithKeys(fn ($action) => [$action->name => $action->hrefFor($row)]);
@endphp

<div class="inline-flex items-center justify-end gap-1">
    @foreach ($inline as $action)
        @if ($action->undo && $action->runsOnServer())
            <x-micro.undo-button method="runRowAction" :params="[$action->name, $table->key($row)]" :label="$action->label" :icon="$action->icon"
                                 :window="$action->undo['window']" :done="$action->undo['done']" variant="ghost" compact />
            @continue
        @endif
        <x-ui.button size="sm" variant="outline" :icon="$action->icon" :attributes="new \Illuminate\View\ComponentAttributeBag($table->actionAttributes($action, $row))">
            {{ $action->label }}
        </x-ui.button>
    @endforeach

    @if ($menu !== [])
        <x-ui.icon-button icon="more-horizontal" size="sm" :label="__('dashboard.tables.row_actions', ['row' => $title])"
                          x-bind="rowTrigger" data-key="{{ $table->key($row) }}"
                          data-actions="{{ implode(' ', array_map(fn ($action) => $action->name, $menu)) }}"
                          :data-links="$links->isNotEmpty() ? $links->toJson() : null" />
    @endif
</div>
