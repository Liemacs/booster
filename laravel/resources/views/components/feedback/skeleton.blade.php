{{--
    Skeleton — placeholder shapes while content loads. Screen readers hear a
    single "Loading…" instead of the shapes.

    <x-feedback.skeleton />                                one line
    <x-feedback.skeleton :lines="3" />                     a paragraph
    <x-feedback.skeleton shape="circle" class="size-10" />
    <x-feedback.skeleton preset="table" :rows="5" :columns="4" />
    <x-feedback.skeleton preset="list" :rows="3" />        avatar + two lines
    <x-feedback.skeleton preset="card" />

    With Livewire: show it with wire:loading, or as a lazy component's placeholder.
--}}
@props([
    'shape' => 'line',
    'lines' => 1,
    'preset' => null,
    'rows' => 3,
    'columns' => 4,
])

@php
    $block = 'skeleton animate-shimmer';
    $widths = ['w-full', 'w-11/12', 'w-4/5', 'w-2/3', 'w-3/4'];
@endphp

<div role="status" aria-busy="true" {{ $attributes->class($preset ? 'w-full' : ($shape === 'line' ? 'w-full space-y-2' : '')) }}>
    <span class="sr-only">{{ __('dashboard.feedback.loading') }}</span>

    @switch($preset)
        @case('table')
            <div aria-hidden="true" class="divide-y">
                @for ($row = 0; $row < $rows; $row++)
                    <div class="grid items-center gap-4 px-4 py-3.5" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr))">
                        @for ($column = 0; $column < $columns; $column++)
                            <div @class([$block, 'h-3', $widths[($row + $column) % count($widths)]])></div>
                        @endfor
                    </div>
                @endfor
            </div>
            @break

        @case('list')
            <div aria-hidden="true" class="space-y-4">
                @for ($row = 0; $row < $rows; $row++)
                    <div class="flex items-center gap-3">
                        <div class="{{ $block }} size-9 shrink-0 rounded-full"></div>
                        <div class="flex-1 space-y-2">
                            <div @class([$block, 'h-3', $widths[$row % 3 + 2]])></div>
                            <div class="{{ $block }} h-2.5 w-1/3"></div>
                        </div>
                    </div>
                @endfor
            </div>
            @break

        @case('card')
            <div aria-hidden="true" class="space-y-4 rounded-lg border bg-card p-5">
                <div class="{{ $block }} h-4 w-1/3"></div>
                <div class="{{ $block }} h-8 w-1/2"></div>
                <div class="space-y-2">
                    <div class="{{ $block }} h-3 w-full"></div>
                    <div class="{{ $block }} h-3 w-4/5"></div>
                </div>
            </div>
            @break

        @default
            @if ($shape === 'circle')
                <div aria-hidden="true" class="{{ $block }} size-full rounded-full"></div>
            @elseif ($shape === 'rect')
                <div aria-hidden="true" class="{{ $block }} size-full rounded-md"></div>
            @else
                @for ($line = 0; $line < $lines; $line++)
                    <div aria-hidden="true" @class([$block, 'h-3', $lines > 1 && $line === $lines - 1 ? 'w-3/5' : 'w-full'])></div>
                @endfor
            @endif
    @endswitch
</div>
