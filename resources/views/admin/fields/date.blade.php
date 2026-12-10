<x-forms.date-picker :label="$field->displayLabel()" wire:model="state.{{ $field->name }}"
                     :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()" />
