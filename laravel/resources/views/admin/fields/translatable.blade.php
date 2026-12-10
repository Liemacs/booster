{{-- Un text pe limbi: câte un control pe limbă, în file (App\Admin\Fields\Field::translatable). --}}
@switch ($field->control)
    @case('rich')
        <x-forms.translatable :label="$field->displayLabel()" type="rich-editor" layout="tabs" wire:model="{{ $model ?? 'state.'.$field->name }}"
                              :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()"
                              :schema="$field->schema" :images="$field->schema === 'full'" :max="$field->translatableMax()" />
        @break

    @case('textarea')
        <x-forms.translatable :label="$field->displayLabel()" type="textarea" layout="tabs" wire:model="{{ $model ?? 'state.'.$field->name }}"
                              :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()"
                              :rows="$field->rows" autosize counter :maxlength="$field->translatableMax()" />
        @break

    @default
        <x-forms.translatable :label="$field->displayLabel()" layout="tabs" wire:model="{{ $model ?? 'state.'.$field->name }}"
                              :required="$field->required" :optional="! $field->required" :hint="$field->displayHint()"
                              counter :maxlength="$field->translatableMax()" autocomplete="off" />
@endswitch
