{{--
    Form label. A required field shows an asterisk (the control itself
    carries `required`, which is what screen readers announce).

    <x-forms.label for="field-email" required>Email</x-forms.label>
    <x-forms.label for="field-bio" optional>Bio</x-forms.label>
--}}
@props([
    'required' => false,
    'optional' => false,
])

<label {{ $attributes->class('inline-flex items-baseline gap-1 text-sm font-medium text-foreground') }}>
    {{ $slot }}
    @if ($required)
        <span aria-hidden="true" class="text-danger-ink">*</span>
    @elseif ($optional)
        <span class="font-normal text-muted-foreground">({{ __('dashboard.forms.optional') }})</span>
    @endif
</label>
