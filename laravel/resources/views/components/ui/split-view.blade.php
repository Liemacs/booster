{{--
    Split view — an editor and its live preview side by side, with a
    divider to drag (or move with ← → on it; a double click centres it).
    Where there is no room for both (under 48rem of its own width) they
    become two tabs: Edit and Preview. The preview stays in view while the
    editor scrolls. The split is remembered per `key` in this browser.

    <x-ui.split-view key="newsletter">
        <x-slot:editor>…fields…</x-slot:editor>
        <x-slot:preview><x-data-display.preview-frame device="mobile">…</x-data-display.preview-frame></x-slot:preview>
    </x-ui.split-view>

    Props: key (remembers the split), split (starting editor width, %: 50),
    min / max (% the editor can take: 30 / 70), editor-label, preview-label.
--}}
@props([
    'key' => null,
    'split' => 50,
    'min' => 30,
    'max' => 70,
    'editorLabel' => null,
    'previewLabel' => null,
])

@php
    $id = 'split-'.($key ?? \Illuminate\Support\Str::random(6));
    $editorLabel ??= __('dashboard.split_view.edit');
    $previewLabel ??= __('dashboard.split_view.preview');
@endphp

<div x-data="splitView" data-key="{{ $key }}" data-split="{{ $split }}" data-min="{{ $min }}" data-max="{{ $max }}"
     x-bind:style="splitStyle" style="--split: {{ $split }}%"
     {{ $attributes->class('split-view @container/split') }}>
    <div role="tablist" aria-label="{{ $editorLabel }} / {{ $previewLabel }}" x-on:keydown="onTabsKeydown($event)"
         class="mb-3 inline-flex rounded-md border bg-muted p-0.5 text-sm @3xl/split:hidden">
        @foreach (['editor' => $editorLabel, 'preview' => $previewLabel] as $pane => $label)
            <button type="button" role="tab" id="{{ $id }}-{{ $pane }}-tab" aria-controls="{{ $id }}-{{ $pane }}"
                    data-pane="{{ $pane }}" x-bind="tab" aria-selected="{{ $pane === 'editor' ? 'true' : 'false' }}" tabindex="{{ $pane === 'editor' ? '0' : '-1' }}"
                    class="rounded-sm px-3 py-1.5 font-medium text-muted-foreground transition-colors hover:text-foreground aria-selected:bg-card aria-selected:text-foreground aria-selected:shadow-xs">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="split-view-panes">
        <section id="{{ $id }}-editor" role="tabpanel" aria-labelledby="{{ $id }}-editor-tab" data-pane="editor" x-bind="panel" class="min-w-0">
            {{ $editor }}
        </section>

        <div x-ref="divider" role="separator" tabindex="0" aria-orientation="vertical" aria-controls="{{ $id }}-editor"
             aria-label="{{ __('dashboard.split_view.resize') }}" aria-valuemin="{{ $min }}" aria-valuemax="{{ $max }}" aria-valuenow="{{ $split }}"
             x-bind="divider"
             class="split-view-divider group/divider hidden cursor-col-resize touch-none justify-center self-stretch rounded-sm focus-visible:outline-2 focus-visible:outline-ring @3xl/split:flex">
            <span aria-hidden="true" class="h-full w-px bg-border transition-colors group-hover/divider:bg-ring group-data-dragging/divider:bg-ring"></span>
        </div>

        <section id="{{ $id }}-preview" role="tabpanel" aria-labelledby="{{ $id }}-preview-tab" data-pane="preview" x-bind="panel"
                 class="min-w-0 @max-3xl/split:hidden @3xl/split:sticky @3xl/split:top-20 @3xl/split:self-start">
            {{ $preview }}
        </section>
    </div>
</div>
