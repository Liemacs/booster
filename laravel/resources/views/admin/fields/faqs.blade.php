{{-- Întrebări frecvente: fiecare cu întrebarea și răspunsul pe limbi; ordinea de aici este cea de pe site. --}}
@php
    $rows = $state[$field->name] ?? [];
    // Acțiunile primesc câmpul prin numărul lui de ordine (fără apostrofuri în wire:click).
    $at = $form->indexOf($field->name);
@endphp

<div class="space-y-4">
    @forelse ($rows as $index => $row)
        <div wire:key="{{ $field->name }}-{{ $index }}-{{ count($rows) }}" class="space-y-4 rounded-lg border bg-subtle p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium">{{ __('admin.faq.item', ['number' => $index + 1]) }}</p>
                <div class="flex items-center gap-1">
                    <x-ui.icon-button icon="arrow-up" size="sm" :label="__('admin.actions.move_up')" :disabled="$loop->first"
                                      wire:click="moveRow({{ $at }}, {{ $index }}, -1)" />
                    <x-ui.icon-button icon="arrow-down" size="sm" :label="__('admin.actions.move_down')" :disabled="$loop->last"
                                      wire:click="moveRow({{ $at }}, {{ $index }}, 1)" />
                    <x-ui.icon-button icon="trash" size="sm" :label="__('admin.actions.remove')"
                                      wire:click="removeRow({{ $at }}, {{ $index }})" />
                </div>
            </div>

            <x-forms.translatable :label="__('admin.fields.question')" layout="tabs" wire:model="state.{{ $field->name }}.{{ $index }}.question"
                                  required maxlength="300" autocomplete="off" />
            <x-forms.translatable :label="__('admin.fields.answer')" type="textarea" layout="tabs" wire:model="state.{{ $field->name }}.{{ $index }}.answer"
                                  required rows="3" autosize counter maxlength="3000" />
            <x-forms.switch :label="__('admin.fields.is_published')" wire:model="state.{{ $field->name }}.{{ $index }}.is_published" />
        </div>
    @empty
        <p class="text-sm text-muted-foreground">{{ __('admin.faq.empty') }}</p>
    @endforelse

    <x-ui.button variant="outline" size="sm" icon="plus" wire:click="addRow({{ $at }})">{{ __('admin.faq.add') }}</x-ui.button>
</div>
