{{--
    Inside a sidebar item: icon (or initial), label, then the badge or
    "soon". In the rail only the icon stays, the badge as a dot on it.
    Included by <x-navigation.sidebar.item> (its variables).
--}}
@unless ($child)
    <span class="relative grid size-5 shrink-0 place-items-center" aria-hidden="true">
        @if ($item->icon)
            <x-ui.icon :name="$item->icon" @class([
                'text-muted-foreground transition-colors group-hover/row:text-foreground group-data-current/row:text-primary-ink',
                'opacity-60' => $soon,
            ]) />
        @else
            <span class="text-xs font-semibold">{{ mb_substr($item->label, 0, 1) }}</span>
        @endif
        @if ($badge)
            <span class="absolute -end-0.5 -top-0.5 hidden size-2 rounded-full ring-2 ring-sidebar rail:block {{ $dots[$badge->tone] }}"></span>
        @endif
    </span>
@endunless
<span class="min-w-0 flex-1 truncate text-start rail:hidden">{{ $item->label }}</span>
@if ($badge)
    <span aria-hidden="true" class="shrink-0 rounded-full px-1.5 text-xs leading-5 font-medium tabular-nums rail:hidden {{ $pills[$badge->tone] }}">{{ $badge->value }}</span>
@elseif ($item->soon)
    <span aria-hidden="true" class="shrink-0 text-xs font-normal text-muted-foreground rail:hidden">{{ __('dashboard.navigation.soon') }}</span>
@endif
