{{--
    Sortable list — reorder by dragging or from the keyboard (↑ / ↓ on an
    item's handle, or its move buttons). Both call the component's method
    with the item and its new position. Dragged, the item is lifted (a
    shadow, a slight tilt with the hand) and the others make room; let go,
    it springs into place (resources/js/data/sortable-list.js). On touch
    screens the handle drags, so the page still scrolls.

    <x-data-display.sortable-list method="reorder">
        @foreach ($tasks as $task)
            <x-data-display.sortable-item :item="$task->id" :label="$task->title" :position="$loop->index" :count="$tasks->count()">
                {{ $task->title }}
            </x-data-display.sortable-item>
        @endforeach
    </x-data-display.sortable-list>

    public function reorder($item, int $position): void
    {
        // move the item, then:
        $this->moved($label, $position, $count, "sortable-$item");   // ReordersItems: announces + keeps focus
    }

    Props: method (Livewire method), variant (bands (default) | lines), hint
    (show the keyboard hint under the list, default true).
--}}
@props([
    'method',
    'variant' => 'bands',
    'hint' => true,
])

<div {{ $attributes->only('class') }}>
    <ul role="list" x-data="sortableList" data-method="{{ $method }}" data-variant="{{ $variant }}"
        @class(['sortable-list', 'space-y-2' => $variant === 'bands', 'divide-y rounded-xl border bg-card' => $variant === 'lines'])>
        {{ $slot }}
    </ul>
    @if ($hint)
        <p class="mt-2 text-xs text-muted-foreground">{{ __('dashboard.data.reorder_hint') }}</p>
    @endif
</div>
