<x-forms.multi-select :label="$field->displayLabel()" wire:model="state.{{ $field->name }}" :options="$field->resolvedOptions()"
                      :max="$field->limit" :placeholder="$field->placeholder ?? __('admin.placeholders.choose')"
                      optional :hint="$field->displayHint()" />
