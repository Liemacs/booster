{{--
    O imagine din biblioteca media: se alege (sau se trage peste previzualizare), se vede pe loc
    și primește textul alternativ — obligatoriu în limba principală de îndată ce există o imagine.
    La salvare ajunge în bibliotecă, iar variantele AVIF / WebP se generează prin coadă.
--}}
@php
    $src = $this->imagePreview($field->name);
    // Câmpul se dă prin numărul lui de ordine: butoanele templatului nu duc bine apostrofurile.
    $remove = 'removeImage('.$form->indexOf($field->name).')';
@endphp

<div class="space-y-3">
    <x-forms.image-upload :label="$field->displayLabel()" wire:model="uploads.{{ $field->name }}" :src="$src"
                          :remove="$remove" shape="square" size="xl" fit="contain"
                          :max-size="config('media.max_upload_kb')" accept="image/jpeg,image/png,image/webp"
                          :required="$field->required" :optional="! $field->required"
                          :hint="$field->displayHint() ?? __('admin.hints.image')" />

    @if ($src)
        <x-forms.translatable :label="__('admin.fields.alt')" layout="tabs" wire:model="state.{{ $field->name }}.alt"
                              required maxlength="200" :hint="__('admin.hints.alt')" autocomplete="off" />
    @endif
</div>
