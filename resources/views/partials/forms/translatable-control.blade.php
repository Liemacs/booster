{{--
    One language of <x-forms.translatable>. Vars from it: $type, $locale, $localeName, $primary, $required,
    $controlAttributes, $copy, $copyText, $dot, $tag (show the language next to the control).
--}}
@php
    $attributesFor = $controlAttributes($locale);
    $isPrimary = $locale === $primary;
    $copyHere = $copy && ! $isPrimary;
@endphp

@if ($type === 'input')
    <x-forms.input :required="$required && $isPrimary" :attributes="$attributesFor">
        @if ($tag)
            <x-slot:leading>
                <span aria-hidden="true" class="ms-2 inline-flex h-5 shrink-0 items-center gap-1 rounded-xs bg-muted px-1.5 text-2xs font-medium uppercase tracking-wide text-muted-foreground">
                    <span data-locale="{{ $locale }}" x-bind:data-state="stateOf($el.dataset.locale)" data-state="empty" class="{{ $dot }}"></span>{{ $locale }}
                </span>
            </x-slot:leading>
        @endif
        @if ($copyHere)
            <x-slot:trailing>
                <button type="button" data-locale="{{ $locale }}" x-show="canCopyInto($el.dataset.locale)" x-cloak x-on:click="copyInto($el.dataset.locale)"
                        aria-label="{{ $copyText }}" x-tooltip="{{ $copyText }}"
                        class="me-1.5 grid size-6 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                    <x-ui.icon name="copy" size="sm" />
                </button>
            </x-slot:trailing>
        @endif
    </x-forms.input>
@else
    @if ($tag || $copyHere)
        <div class="flex min-h-5 items-center justify-between gap-2 text-xs">
            @if ($tag)
                <span class="inline-flex items-center gap-1.5 text-muted-foreground">
                    <span data-locale="{{ $locale }}" x-bind:data-state="stateOf($el.dataset.locale)" data-state="empty" class="{{ $dot }}" aria-hidden="true"></span>
                    {{ $localeName }}
                </span>
            @else
                <span></span>
            @endif
            @if ($copyHere)
                <button type="button" data-locale="{{ $locale }}" x-show="canCopyInto($el.dataset.locale)" x-cloak x-on:click="copyInto($el.dataset.locale)"
                        class="inline-flex items-center gap-1 rounded-xs py-1 text-primary-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-ring">
                    <x-ui.icon name="copy" size="xs" /> {{ $copyText }}
                </button>
            @endif
        </div>
    @endif

    @if ($type === 'rich-editor')
        <x-forms.rich-editor :required="$required && $isPrimary" :attributes="$attributesFor" />
    @else
        <x-forms.textarea :required="$required && $isPrimary" :attributes="$attributesFor" />
    @endif
@endif
