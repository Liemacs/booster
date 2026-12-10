{{--
    O listă de rânduri (App\Admin\Fields\Field::list): fiecare rând cu câmpurile lui, în ordinea de pe site.
    Rândurile se adaugă, se mută și se șterg; imaginile alese într-un rând intră în biblioteca media la salvare.
--}}
@php
    $rows = $state[$field->name] ?? [];
    // Acțiunile primesc câmpul prin numărul lui de ordine (fără apostrofuri în wire:click).
    $at = $form->indexOf($field->name);
    $item = trans()->has('admin.items.'.$field->name) ? 'admin.items.'.$field->name : 'admin.list.item';
    $full = count($rows) >= ($field->limit ?? 20);
@endphp

<div class="space-y-4">
    <div>
        <x-forms.label>{{ $field->displayLabel() }}</x-forms.label>
        @if ($field->displayHint())
            <x-forms.hint>{{ $field->displayHint() }}</x-forms.hint>
        @endif
    </div>

    @forelse ($rows as $index => $row)
        <div wire:key="{{ $field->name }}-{{ $row['_key'] ?? $index }}" class="space-y-4 rounded-lg border bg-subtle p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium">{{ __($item, ['number' => $index + 1]) }}</p>
                <div class="flex items-center gap-1">
                    <x-ui.icon-button icon="arrow-up" size="sm" :label="__('admin.actions.move_up')" :disabled="$loop->first"
                                      wire:click="moveRow({{ $at }}, {{ $index }}, -1)" />
                    <x-ui.icon-button icon="arrow-down" size="sm" :label="__('admin.actions.move_down')" :disabled="$loop->last"
                                      wire:click="moveRow({{ $at }}, {{ $index }}, 1)" />
                    <x-ui.icon-button icon="trash" size="sm" :label="__('admin.actions.remove')"
                                      wire:click="removeRow({{ $at }}, {{ $index }})" />
                </div>
            </div>

            @foreach ($field->fields as $position => $sub)
                @php
                    $model = 'state.'.$field->name.'.'.$index.'.'.$sub->name;
                @endphp

                @if ($sub->type === 'image')
                    @php
                        $src = $this->rowImagePreview($field->name, $index, $sub->name);
                        $upload = \App\Admin\Fields\Field::rowUpload($field->name, (string) ($row['_key'] ?? ''), $sub->name);
                    @endphp
                    <div class="space-y-3">
                        <x-forms.image-upload :label="$sub->displayLabel()" wire:model="uploads.{{ $upload }}" :src="$src"
                                              :remove="'removeRowImage('.$at.', '.$index.', '.$position.')'" shape="square" size="lg" fit="contain"
                                              :max-size="config('media.max_upload_kb')" accept="image/jpeg,image/png,image/webp"
                                              optional :hint="$sub->displayHint() ?? __('admin.hints.image')" />
                        @if ($src)
                            <x-forms.translatable :label="__('admin.fields.alt')" layout="tabs" wire:model="{{ $model }}.alt"
                                                  required maxlength="200" :hint="__('admin.hints.alt')" autocomplete="off" />
                        @endif
                    </div>
                @else
                    @include('admin.fields.'.$sub->type, ['field' => $sub, 'model' => $model])
                @endif
            @endforeach
        </div>
    @empty
        <p class="text-sm text-muted-foreground">{{ __('admin.list.empty') }}</p>
    @endforelse

    @unless ($full)
        <x-ui.button variant="outline" size="sm" icon="plus" wire:click="addRow({{ $at }})">{{ __('admin.list.add') }}</x-ui.button>
    @endunless
</div>
