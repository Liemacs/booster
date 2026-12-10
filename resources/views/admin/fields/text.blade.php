<x-forms.input :type="$field->inputType" :label="$field->displayLabel()" wire:model="{{ $model ?? 'state.'.$field->name }}"
               :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()"
               :maxlength="$field->max" :placeholder="$field->placeholder" :prefix="$field->prefix" autocomplete="off" />
