{{--
    Rich editor — formatted text (Tiptap), with a toolbar, a menu for the
    selection, a "/" block menu and a live word count. Without JavaScript
    the plain textarea stays and still submits.

    <x-forms.rich-editor label="Description" wire:model="description" />
    <x-forms.rich-editor label="Article" wire:model="body" schema="full" images :max="20000" />

    Save it cleaned — the browser's HTML is never trusted:
        $post->body = EditorSchema::preset('full')->sanitize($this->body);

    Props
      label, hint, required, optional, error   field wiring
      schema       basic (bold, italic, underline, link, lists) | full (+ headings,
                   inline code, quote, code block, divider, image)
      images       image button and "/ Image": the Livewire component uses
                   WithFileUploads and App\Dashboard\Editor\WithEditorImages
      max          character limit (the counter turns red near it)
      placeholder  shown while empty (default: the "/" hint)
      value        initial HTML without a model
    Keyboard: Alt+F10 toolbar · Ctrl/⌘+K link · "/" blocks · the usual
    Ctrl/⌘+B, I, U, Z shortcuts.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'schema' => 'basic',
    'images' => false,
    'max' => null,
    'placeholder' => null,
    'value' => null,
])

@php
    $model = \App\Dashboard\Forms\Field::model($attributes);
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $editorSchema = \App\Dashboard\Editor\EditorSchema::preset($schema);
    if (! $images) {
        $editorSchema = $editorSchema->without('image');
    }

    // command => [feature, icon or text, toggle?, shortcut]
    $groups = [
        ['bold' => ['bold', 'bold', true, 'Mod-B'], 'italic' => ['italic', 'italic', true, 'Mod-I'], 'underline' => ['underline', 'underline', true, 'Mod-U'], 'code' => ['code', 'code', true, 'Mod-E']],
        ['heading2' => ['heading', 'H2', true, 'Mod-Alt-2'], 'heading3' => ['heading', 'H3', true, 'Mod-Alt-3']],
        ['bulletList' => ['bulletList', 'list-bullet', true, 'Mod-Shift-8'], 'orderedList' => ['orderedList', 'list-ordered', true, 'Mod-Shift-7'], 'blockquote' => ['blockquote', 'quote', true, 'Mod-Shift-B'], 'codeBlock' => ['codeBlock', '{ }', true, 'Mod-Alt-C'], 'horizontalRule' => ['horizontalRule', 'minus', false, null]],
        ['link' => ['link', 'link', true, 'Mod-K'], 'image' => ['image', 'image', false, null]],
        ['undo' => [null, 'undo', false, 'Mod-Z'], 'redo' => [null, 'redo', false, 'Mod-Shift-Z'], 'clear' => [null, 'eraser', false, null]],
    ];
    // Tooltip keys ("mod+shift+8") and the announced shortcut ("Control+Shift+8 Meta+Shift+8").
    $shortcuts = collect($groups)->collapse()->filter(fn ($tool) => $tool[3] !== null)->map(fn ($tool) => [
        'tooltip' => strtolower(str_replace('-', '+', $tool[3])),
        'aria' => str_replace(['Mod', '-'], ['Control', '+'], $tool[3]).' '.str_replace(['Mod', '-'], ['Meta', '+'], $tool[3]),
    ])->all();
    $groups = array_values(array_filter(array_map(
        fn ($group) => array_filter($group, fn ($tool) => $tool[0] === null || $editorSchema->has($tool[0])),
        $groups,
    )));
    $iconNames = ['bold', 'italic', 'underline', 'code', 'list-bullet', 'list-ordered', 'quote', 'minus', 'link', 'image', 'undo', 'redo', 'eraser'];

    $labels = [
        'words' => __('dashboard.forms.editor.words', ['count' => ':count']),
        'characters' => __('dashboard.forms.editor.characters', ['count' => ':count', 'max' => ':max']),
        'blocks' => collect(['paragraph', 'heading2', 'heading3', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'horizontalRule', 'image'])
            ->mapWithKeys(fn ($block) => [$block => __('dashboard.forms.editor.'.$block)])->all(),
    ];
    $describedBy = implode(' ', array_keys(array_filter([$field->hintId() => (bool) $hint, $field->errorId() => (bool) $field->error])));
    $toolClass = 'grid h-8 min-w-8 place-items-center rounded-md px-1.5 text-sm font-semibold text-muted-foreground transition-colors duration-fast hover:bg-subtle hover:text-foreground aria-pressed:bg-subtle aria-pressed:text-foreground disabled:pointer-events-none disabled:opacity-40';
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="richEditor" data-schema="{{ json_encode($editorSchema->toArray()) }}" data-labels="{{ json_encode($labels) }}"
         data-model="{{ $model }}" data-label="{{ $label ?? $attributes->get('aria-label') }}" data-describedby="{{ $describedBy }}"
         data-placeholder="{{ $placeholder ?? __('dashboard.forms.editor.slash_hint') }}"
         @if ($max) data-max="{{ $max }}" @endif @if ($field->error) data-invalid @endif
         class="rounded-md border border-input bg-card text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20 data-invalid:border-danger">
        <div x-ref="toolbar" x-show="ready" x-cloak role="toolbar" aria-label="{{ __('dashboard.forms.editor.toolbar') }}" aria-controls="{{ $field->id }}-content"
             x-on:keydown="toolbarKeydown($event)" data-tooltip-group class="flex flex-wrap items-center gap-0.5 border-b p-1">
            @foreach ($groups as $group)
                @if (! $loop->first)
                    <span class="mx-1 h-5 w-px bg-border" aria-hidden="true"></span>
                @endif
                @foreach ($group as $command => [$feature, $face, $toggle, $shortcut])
                    <button type="button" data-command="{{ $command }}" data-label="{{ __('dashboard.forms.editor.'.$command) }}"
                            aria-label="{{ __('dashboard.forms.editor.'.$command) }}" x-tooltip="{{ __('dashboard.forms.editor.'.$command) }}"
                            @if ($shortcut) data-tooltip-shortcut="{{ $shortcuts[$command]['tooltip'] }}" aria-keyshortcuts="{{ $shortcuts[$command]['aria'] }}" @endif
                            x-bind="{{ $toggle ? 'toggleTool' : 'actionTool' }}" class="{{ $toolClass }}">
                        @if (in_array($face, $iconNames, true))
                            <x-ui.icon :name="$face" size="sm" />
                        @else
                            <span aria-hidden="true" class="text-xs">{{ $face }}</span>
                        @endif
                    </button>
                @endforeach
            @endforeach
            <span x-show="imageBusy" x-cloak class="ms-auto flex items-center gap-1.5 px-2 text-xs text-muted-foreground" role="status">
                <x-feedback.spinner size="sm" /> {{ __('dashboard.forms.editor.uploading_image') }}
            </span>
        </div>

        <div x-show="linkOpen" x-cloak class="flex flex-wrap items-center gap-2 border-b bg-muted/60 px-2 py-1.5">
            <x-ui.icon name="link" size="sm" class="text-muted-foreground" />
            <input x-ref="linkInput" type="url" x-model="linkUrl" x-on:keydown="linkKeydown($event)" placeholder="https://"
                   aria-label="{{ __('dashboard.forms.editor.link_address') }}"
                   class="h-control-sm min-w-40 flex-1 rounded-md border border-input bg-card px-2.5 text-sm focus:border-ring focus:ring-3 focus:ring-ring/20 focus:outline-none">
            <x-ui.button size="sm" :loading="false" x-on:click="applyLink">{{ __('dashboard.forms.editor.apply') }}</x-ui.button>
            <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="removeLink">{{ __('dashboard.forms.editor.remove_link') }}</x-ui.button>
            <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="closeLink">{{ __('dashboard.forms.editor.cancel') }}</x-ui.button>
        </div>

        <div x-ref="surface" class="relative" wire:ignore>
            <div x-ref="content" id="{{ $field->id }}-content" class="min-h-40"></div>

            {{-- Selection menu: Tiptap moves it next to the text. --}}
            <div x-ref="bubble" style="visibility: hidden" data-tooltip-group class="z-(--z-dropdown) flex items-center gap-0.5 rounded-lg border bg-popover p-1 shadow-md">
                @foreach (['bold' => ['bold', 'bold'], 'italic' => ['italic', 'italic'], 'underline' => ['underline', 'underline'], 'code' => ['code', 'code'], 'link' => ['link', 'link']] as $command => [$feature, $icon])
                    @if ($editorSchema->has($feature))
                        <button type="button" data-command="{{ $command }}" data-label="{{ __('dashboard.forms.editor.'.$command) }}"
                                aria-label="{{ __('dashboard.forms.editor.'.$command) }}" x-tooltip="{{ __('dashboard.forms.editor.'.$command) }}"
                                data-tooltip-shortcut="{{ $shortcuts[$command]['tooltip'] }}" aria-keyshortcuts="{{ $shortcuts[$command]['aria'] }}"
                                x-bind="toggleTool" class="{{ $toolClass }}">
                            <x-ui.icon :name="$icon" size="sm" />
                        </button>
                    @endif
                @endforeach
            </div>

            {{-- "/" block menu --}}
            <ul x-show="slashOpen" x-cloak x-bind:style="slashStyle" role="listbox" aria-label="{{ __('dashboard.forms.editor.blocks') }}"
                class="absolute z-(--z-dropdown) w-56 rounded-lg border bg-popover p-1 text-popover-foreground shadow-md">
                <template x-for="(item, index) in slashItems" :key="item.id">
                    <li role="option" x-bind:data-index="index" x-bind:class="slashItemClass(index)" x-on:mousedown.prevent x-on:click="pickSlashFrom($event)"
                        class="cursor-default rounded-md px-2 py-1.5 text-sm hover:bg-subtle" x-text="item.label"></li>
                </template>
            </ul>
        </div>

        <textarea x-ref="textarea" id="{{ $field->id }}" x-bind:hidden="ready" rows="8"
                  @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
                  {{ $attributes->except('class')->merge($field->aria((bool) $hint))->class('block w-full resize-y rounded-md bg-transparent px-3.5 py-3 outline-none') }}>{{ $value }}</textarea>

        @if ($images)
            <input x-ref="imageInput" type="file" accept="image/*" class="hidden" tabindex="-1" x-on:change="imagePicked($event)">
        @endif

        <div x-show="ready" x-cloak class="flex items-center justify-end gap-3 border-t px-3 py-1.5 text-xs text-muted-foreground tabular-nums">
            <span x-text="wordsLabel"></span>
            @if ($max)
                <span x-text="charactersLabel" x-bind:class="limitClass"></span>
            @endif
        </div>
    </div>
</x-forms.field>
