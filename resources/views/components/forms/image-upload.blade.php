{{--
    Image upload — a preview (round for avatars, square for logos and
    covers) with Upload / Change and Remove. The picked image shows at once;
    drop an image on the preview too. Needs `use WithFileUploads`.

    <x-forms.image-upload label="Photo" wire:model="photo" :max-size="1024"
                          :src="$photo?->temporaryUrl() ?? $user->avatar_url" remove="removePhoto" />

    <x-forms.image-upload label="Logo" wire:model="logo" shape="square" accept="image/png,image/svg+xml" />

    Props
      label, hint, required, optional, error   field wiring
      src          the current image (a temporary upload's temporaryUrl() or a stored URL)
      shape        circle (default) | square
      size         md (64px) | lg (96px, default) | xl (128px)
      fit          cover (default: fills the shape) | contain (the whole image, for logos)
      surface      default | dark — the preview's background (a light logo for dark themes shows on dark)
      accept       default image/* — checked before uploading
      max-size     KB, checked before uploading (validate on the server as well)
      remove       Livewire method for Remove; without it Remove empties the model
      disabled
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'src' => null,
    'shape' => 'circle',
    'size' => 'lg',
    'fit' => 'cover',
    'surface' => 'default',
    'accept' => 'image/*',
    'maxSize' => null,
    'remove' => null,
    'disabled' => false,
])

@php
    $model = \App\Dashboard\Forms\Field::model($attributes);
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $sizes = ['md' => 'size-16', 'lg' => 'size-24', 'xl' => 'size-32'];
    $radius = $shape === 'square' ? 'rounded-xl' : 'rounded-full';
    $fitting = $fit === 'contain' ? 'object-contain p-2' : 'object-cover';
    $requirements = array_filter([
        $maxSize ? __('dashboard.forms.upload.max_size', ['size' => \Illuminate\Support\Number::fileSize($maxSize * 1024)]) : null,
    ]);
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="imageUpload" class="flex items-center gap-4"
         {{ \App\Dashboard\Forms\UploadedFiles::attributes($model, $accept, $maxSize, 1, 0, $remove) }}>
        <label for="{{ $field->id }}" @if ($field->error) data-invalid @endif
               x-on:dragenter="dragEnter($event)" x-on:dragleave="dragLeave" x-on:dragover="dragOver($event)" x-on:drop="drop($event)"
               x-bind:data-dragging="draggingAttr"
               @class([
                   'group/drop relative shrink-0 overflow-hidden border bg-subtle transition-[border-color,box-shadow] duration-fast',
                   'has-focus-visible:border-ring has-focus-visible:ring-3 has-focus-visible:ring-ring/20',
                   'data-dragging:border-primary data-dragging:ring-3 data-dragging:ring-primary/30 data-invalid:border-danger',
                   'cursor-pointer' => ! $disabled,
                   'cursor-not-allowed opacity-60' => $disabled,
                   // The dark theme's tokens, on the preview only.
                   'dark' => $surface === 'dark',
                   $sizes[$size] ?? $sizes['lg'],
                   $radius,
               ])>
            @if ($src)
                <img src="{{ $src }}" alt="" x-show="! hasLocal" class="size-full {{ $fitting }}">
            @else
                <span x-show="! hasLocal" class="grid size-full place-items-center text-muted-foreground">
                    <x-ui.icon name="image" size="lg" />
                </span>
            @endif
            <img x-show="hasLocal" x-cloak x-bind:src="localUrl" alt="" class="size-full {{ $fitting }}">

            <span x-show="overlayShown" x-cloak aria-hidden="true"
                  class="absolute inset-0 grid place-items-center bg-foreground/55 text-xs font-medium text-background tabular-nums">
                <span x-show="dragging"><x-ui.icon name="upload" /></span>
                <span x-show="uploading" x-text="progressLabel"></span>
            </span>

            <input type="file" id="{{ $field->id }}" class="sr-only" accept="{{ $accept }}"
                   @if ($disabled) disabled @endif @if ($required) required @endif
                   {{ $attributes->except('class')->merge($field->aria((bool) $hint)) }}>
        </label>

        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button size="sm" variant="outline" icon="upload" :loading="false" :disabled="$disabled" x-on:click="browse">
                    {{ $src ? __('dashboard.forms.upload.change_image') : __('dashboard.forms.upload.upload_image') }}
                </x-ui.button>
                @if ($src && ! $disabled)
                    @if ($remove)
                        <x-ui.button size="sm" variant="ghost" :wire:click="$remove">{{ __('dashboard.forms.upload.remove_image') }}</x-ui.button>
                    @else
                        <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="clearModel">{{ __('dashboard.forms.upload.remove_image') }}</x-ui.button>
                    @endif
                @endif
                <x-ui.icon-button icon="x" size="xs" x-show="uploading" x-cloak :label="__('dashboard.forms.upload.cancel')" x-on:click="cancel" />
            </div>
            @if ($requirements)
                <p class="text-xs text-muted-foreground">{{ implode(' · ', $requirements) }}</p>
            @endif
            <ul x-show="rejected.length" x-cloak role="alert" class="space-y-1 text-sm text-danger-ink">
                <template x-for="message in rejected" :key="message">
                    <li x-text="message"></li>
                </template>
            </ul>
            <p x-show="failed" x-cloak role="alert" class="text-sm text-danger-ink">{{ __('dashboard.forms.upload.failed') }}</p>
        </div>
    </div>
</x-forms.field>
