<x-forms.switch :label="$field->displayLabel()" :description="$field->displayHint()" wire:model="{{ $model ?? 'state.'.$field->name }}" align="between" />
