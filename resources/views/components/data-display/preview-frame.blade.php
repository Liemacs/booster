{{--
    Preview frame: shows content at a real device width (media queries behave
    as on that device), scaled to fit; height follows the content; the page
    theme is mirrored live. Logic: resources/js/components/preview-frame.js.

    <x-data-display.preview-frame device="mobile"> …any Blade… </x-data-display.preview-frame>
    <x-data-display.preview-frame src="/users" device="tablet" :height="720" />

    The frame loads when it comes near the screen (loading="lazy").

    Props: src (URL; otherwise the slot is rendered in the blank layout),
    device fit|desktop|tablet|mobile, height (fixed px; default follows the
    content), label (accessible name of the frame).
--}}
@props([
    'src' => null,
    'device' => 'fit',
    'height' => null,
    'label' => null,
])

@php
    $label ??= __('dashboard.preview.label');
    $srcdoc = $src ? null : view('layouts.blank', ['slot' => $slot, 'title' => $label, 'embedded' => true])->render();
    $devices = [
        'fit' => __('dashboard.preview.fit'),
        'desktop' => __('dashboard.preview.desktop'),
        'tablet' => __('dashboard.preview.tablet'),
        'mobile' => __('dashboard.preview.mobile'),
    ];
@endphp

<div x-data="previewFrame" data-device="{{ $device }}" @if ($height) data-height="{{ $height }}" @endif
     {{ $attributes->class('w-full space-y-2') }}>
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <div role="group" aria-label="{{ __('dashboard.preview.device') }}" class="inline-flex rounded-md border bg-card p-0.5">
            @foreach ($devices as $value => $name)
                <button type="button" data-device-option="{{ $value }}" x-on:click="selectDevice"
                        aria-pressed="{{ $value === $device ? 'true' : 'false' }}"
                        class="rounded-sm px-2.5 py-1 font-medium text-muted-foreground transition-colors hover:text-foreground aria-pressed:bg-subtle aria-pressed:text-foreground">
                    {{ $name }}
                </button>
            @endforeach
        </div>

        <span class="text-muted-foreground" x-text="dimensions"></span>

        <label class="ml-auto inline-flex items-center gap-1.5 text-muted-foreground">
            <span class="sr-only">{{ __('dashboard.preview.zoom') }}</span>
            <select x-model="zoom" class="h-control-xs rounded-sm border bg-card px-1.5 text-foreground">
                <option value="fit">{{ __('dashboard.preview.fit') }}</option>
                <option value="50">50%</option>
                <option value="75">75%</option>
                <option value="100">100%</option>
            </select>
        </label>

        @if ($src)
            <a href="{{ $src }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 py-1 font-medium text-primary-ink hover:underline">
                {{ __('dashboard.preview.open') }}
                <x-ui.icon name="external-link" size="sm" />
            </a>
        @endif
    </div>

    <div x-ref="viewport" class="w-full overflow-x-auto rounded-md border bg-background">
        <div class="relative mx-auto" x-bind:style="sizerStyle">
            <iframe x-ref="frame" title="{{ $label }}" loading="lazy"
                    @if ($src) src="{{ $src }}" @else srcdoc="{{ $srcdoc }}" @endif
                    class="absolute left-0 top-0 origin-top-left border-0 bg-background"
                    x-bind:style="frameStyle"></iframe>
        </div>
    </div>
</div>
