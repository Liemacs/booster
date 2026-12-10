<x-forms.textarea :label="$field->displayLabel()" wire:model="{{ $model ?? 'state.'.$field->name }}"
                  :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()"
                  :rows="$field->rows" autosize counter :maxlength="$field->max ?? 5000" :placeholder="$field->placeholder" />
