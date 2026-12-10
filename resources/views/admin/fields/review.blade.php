{{-- Ce traduceri mai așteaptă să fie verificate: un comutator pe fiecare limbă secundară. --}}
<div class="space-y-3">
    <p class="text-sm text-muted-foreground">{{ __('admin.hints.review_locales') }}</p>
    @foreach (\App\Support\Locales::secondary() as $locale)
        <x-forms.switch :label="__('admin.fields.review_locale', ['locale' => \App\Support\Locales::name($locale)])"
                        wire:model="state.{{ $field->name }}.{{ $locale }}" align="between" />
    @endforeach
</div>
