{{-- Un câmp de formular, cu eticheta lui și, după trimiterea fără JavaScript, eroarea. --}}
@props(['name', 'label', 'type' => 'text', 'optional' => false, 'multiline' => false, 'rows' => 4])

@php($errors ??= new \Illuminate\Support\ViewErrorBag)

<label class="contact-field">
    <span>{{ $label }}@if ($optional) <span class="contact-form__optional">{{ __('front.contact.optional') }}</span>@endif</span>
    @if ($multiline)
        <textarea name="{{ $name }}" rows="{{ $rows }}" {{ $attributes }} @required(! $optional)>{{ old($name) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" {{ $attributes }} @required(! $optional)>
    @endif
    @error($name)
        <span class="contact-form__status" data-state="error">{{ $message }}</span>
    @enderror
</label>
