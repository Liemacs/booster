{{-- O listă de texte pe limbi (de ex. motivele din formularul de contact), în ordinea de pe site. --}}
@php
    $rows = $state[$field->name] ?? [];
    // Acțiunile primesc câmpul prin numărul lui de ordine (fără apostrofuri în wire:click).
    $at = $form->indexOf($field->name);
    // Eticheta rândului și a butonului, dacă lista are una a ei („Aroma 1”, „Adaugă o aromă”).
    $item = trans()->has('admin.items.'.$field->name) ? 'admin.items.'.$field->name : 'admin.lines.item';
    $add = trans()->has('admin.items_add.'.$field->name) ? 'admin.items_add.'.$field->name : 'admin.lines.add';
@endphp

<div class="space-y-3">
    <x-forms.label>{{ $field->displayLabel() }}</x-forms.label>
    @if ($field->displayHint())
        <x-forms.hint>{{ $field->displayHint() }}</x-forms.hint>
    @endif

    @foreach ($rows as $index => $row)
        <div wire:key="{{ $field->name }}-{{ $index }}-{{ count($rows) }}" class="flex items-start gap-2">
            <div class="min-w-0 flex-1">
                <x-forms.translatable :label="__($item, ['number' => $index + 1])" wire:model="state.{{ $field->name }}.{{ $index }}"
                                      required :maxlength="$field->max ?? 120" autocomplete="off" />
            </div>
            <div class="flex items-center gap-1 pt-6">
                <x-ui.icon-button icon="arrow-up" size="sm" :label="__('admin.actions.move_up')" :disabled="$loop->first"
                                  wire:click="moveRow({{ $at }}, {{ $index }}, -1)" />
                <x-ui.icon-button icon="arrow-down" size="sm" :label="__('admin.actions.move_down')" :disabled="$loop->last"
                                  wire:click="moveRow({{ $at }}, {{ $index }}, 1)" />
                <x-ui.icon-button icon="trash" size="sm" :label="__('admin.actions.remove')"
                                  wire:click="removeRow({{ $at }}, {{ $index }})" />
            </div>
        </div>
    @endforeach

    <x-ui.button variant="outline" size="sm" icon="plus" wire:click="addRow({{ $at }})">{{ __($add) }}</x-ui.button>
</div>
