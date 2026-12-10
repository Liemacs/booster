{{--
    File upload — a drop zone over a real file input, a progress bar and
    the list of files. Needs `use WithFileUploads` on the Livewire component.

    <x-forms.file-upload label="Attachments" wire:model="attachments" :files="$attachments"
                         multiple accept=".pdf,.docx,image/*" :max-size="2048" :max-files="5" />

    The files are the model's temporary uploads; files stored earlier can join the list:
    <x-forms.file-upload wire:model="attachments" :files="[...$stored, ...$attachments]" remove="deleteDocument" multiple />

    Props
      label, hint, required, optional, error   field wiring (errors on name and name.*)
      multiple     several files; new ones are added to the list
      accept       ".pdf,.docx,image/*" — checked before uploading too
      max-size     KB per file, checked before uploading (validate on the server as well)
      max-files    how many files the list may hold
      files        what to list: temporary uploads, UploadedFile objects or
                   stored files as ['id' => …, 'name' => …, 'size' => bytes, 'url' => preview]
      remove       Livewire method called with the id of a stored file
      disabled

    Temporary uploads are removed through Livewire ($wire.$removeUpload);
    keyboard users reach the input itself (Enter / Space opens the picker).
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'multiple' => false,
    'accept' => null,
    'maxSize' => null,
    'maxFiles' => null,
    'files' => [],
    'remove' => null,
    'disabled' => false,
])

@php
    $model = \App\Dashboard\Forms\Field::model($attributes);
    $error ??= $model ? \App\Dashboard\Forms\Field::errorFor($model) ?? \App\Dashboard\Forms\Field::errorFor($model.'.*') : null;
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $accept = is_array($accept) ? implode(',', $accept) : $accept;
    $rows = \App\Dashboard\Forms\UploadedFiles::rows($files);

    $types = collect(explode(',', (string) $accept))->map(fn ($token) => trim($token))->filter()->map(fn ($token) => match (true) {
        str_starts_with($token, '.') => strtoupper(substr($token, 1)),
        str_ends_with($token, '/*') => ucfirst(strstr($token, '/', true)),
        default => strtoupper(substr(strrchr($token, '/') ?: $token, 1)),
    })->unique()->implode(', ');

    $requirements = array_filter([
        $types ? __('dashboard.forms.upload.accepted', ['types' => $types]) : null,
        $maxSize ? __('dashboard.forms.upload.max_size', ['size' => \Illuminate\Support\Number::fileSize($maxSize * 1024)]) : null,
        $multiple && $maxFiles ? trans_choice('dashboard.forms.upload.max_files', $maxFiles) : null,
    ]);
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="fileUpload" class="space-y-3"
         {{ \App\Dashboard\Forms\UploadedFiles::attributes($model, $accept, $maxSize, $multiple ? $maxFiles : 1, count($rows), $remove) }}>
        <label for="{{ $field->id }}" @if ($field->error) data-invalid @endif
               x-on:dragenter="dragEnter($event)" x-on:dragleave="dragLeave" x-on:dragover="dragOver($event)" x-on:drop="drop($event)"
               x-bind:data-dragging="draggingAttr"
               @class([
                   'group/drop relative flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-input bg-card px-6 py-7 text-center',
                   'transition-[background-color,border-color,box-shadow] duration-fast',
                   'has-focus-visible:border-ring has-focus-visible:ring-3 has-focus-visible:ring-ring/20',
                   'data-dragging:border-primary data-dragging:bg-primary-soft data-invalid:border-danger',
                   'cursor-pointer hover:border-control hover:bg-muted/50' => ! $disabled,
                   'cursor-not-allowed opacity-60' => $disabled,
               ])>
            <span class="grid size-10 place-items-center rounded-full bg-subtle text-muted-foreground transition-transform duration-base ease-out motion-safe:group-data-dragging/drop:-translate-y-0.5 group-data-dragging/drop:bg-primary group-data-dragging/drop:text-primary-foreground">
                <x-ui.icon name="upload" />
            </span>
            <span class="text-sm" x-show="! dragging">
                {{ $multiple ? __('dashboard.forms.upload.drop_here') : __('dashboard.forms.upload.drop_one') }}
                <span class="font-medium text-primary-ink">{{ __('dashboard.forms.upload.browse') }}</span>
            </span>
            <span class="text-sm font-medium text-primary-ink" x-show="dragging" x-cloak>{{ __('dashboard.forms.upload.drop_now') }}</span>
            @if ($requirements)
                <span class="text-xs text-muted-foreground">{{ implode(' · ', $requirements) }}</span>
            @endif

            <input type="file" id="{{ $field->id }}" class="sr-only"
                   @if ($multiple) multiple @endif @if ($accept) accept="{{ $accept }}" @endif
                   @if ($disabled) disabled @endif @if ($required) required @endif
                   {{ $attributes->except('class')->merge($field->aria((bool) $hint)) }}>
        </label>

        <div x-show="uploading" x-cloak class="flex items-center gap-3">
            <div role="progressbar" aria-label="{{ __('dashboard.forms.upload.uploading') }}" aria-valuemin="0" aria-valuemax="100"
                 x-bind:aria-valuenow="progress" class="h-1.5 flex-1 overflow-hidden rounded-full bg-subtle">
                <div class="h-full rounded-full bg-primary transition-[width] duration-fast ease-out" x-bind:style="progressStyle"></div>
            </div>
            <span class="w-9 text-end text-xs tabular-nums text-muted-foreground" aria-hidden="true" x-text="progressLabel"></span>
            <x-ui.icon-button icon="x" size="xs" :label="__('dashboard.forms.upload.cancel')" x-on:click="cancel" />
        </div>

        <ul x-show="rejected.length" x-cloak role="alert" class="space-y-1 text-sm text-danger-ink">
            <template x-for="message in rejected" :key="message">
                <li class="flex items-start gap-1.5"><x-ui.icon name="alert-circle" size="sm" class="mt-0.5" /><span x-text="message"></span></li>
            </template>
        </ul>
        <p x-show="failed" x-cloak role="alert" class="text-sm text-danger-ink">{{ __('dashboard.forms.upload.failed') }}</p>

        @if ($rows)
            <ul role="list" class="divide-y rounded-lg border bg-card">
                @foreach ($rows as $row)
                    <li wire:key="upload-{{ $row['id'] }}" class="flex items-center gap-3 px-3 py-2">
                        @if ($row['preview'])
                            <img src="{{ $row['preview'] }}" alt="" class="size-9 shrink-0 rounded-md border object-cover">
                        @else
                            <span class="grid size-9 shrink-0 place-items-center rounded-md bg-subtle text-muted-foreground">
                                <x-ui.icon :name="$row['icon']" size="sm" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $row['name'] }}</p>
                            @if ($row['size'])
                                <p class="text-xs text-muted-foreground tabular-nums">{{ $row['size'] }}</p>
                            @endif
                        </div>
                        @if ($row['temporary'] || $remove)
                            <x-ui.icon-button icon="x" size="sm" :label="__('dashboard.forms.remove', ['label' => $row['name']])"
                                              :data-file="$row['id']" :x-on:click="$row['temporary'] ? 'removeTemporary($event)' : 'removeStored($event)'" />
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-forms.field>
