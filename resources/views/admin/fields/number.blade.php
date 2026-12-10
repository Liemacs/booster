<x-forms.number :label="$field->displayLabel()" wire:model="{{ $model ?? 'state.'.$field->name }}" :min="$field->min" :max="$field->max"
                :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()" />
