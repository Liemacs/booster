<x-forms.select :label="$field->displayLabel()" wire:model="{{ $model ?? 'state.'.$field->name }}" :options="$field->resolvedOptions()"
                :placeholder="$field->placeholder ?? __($field->required ? 'admin.placeholders.choose' : 'admin.placeholders.none')"
                :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()" />
