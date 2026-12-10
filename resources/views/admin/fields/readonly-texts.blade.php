{{-- Un text pe limbi, doar de citit: $texts (limbă → text simplu). --}}
<div class="space-y-1.5">
    @foreach ($texts as $locale => $text)
        <p class="flex items-baseline gap-2">
            <x-ui.badge size="sm" class="shrink-0">{{ strtoupper($locale) }}</x-ui.badge>
            @if ($text !== '')
                <span class="min-w-0 whitespace-pre-line" lang="{{ $locale }}">{{ $text }}</span>
            @else
                <span class="text-muted-foreground">{{ __('admin.readonly.empty') }}</span>
            @endif
        </p>
    @endforeach
</div>
