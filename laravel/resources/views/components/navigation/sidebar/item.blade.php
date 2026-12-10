{{--
    One item of <x-navigation.sidebar> (a NavigationItem): a link, a section
    that opens its children, or a page that does not exist yet ("soon").
    Children are drawn one level deep, without icons.

    <x-navigation.sidebar.item :item="$item" />
--}}
@props([
    'item',
    'child' => false,
])

@php
    $children = $child ? [] : $item->visibleChildren();
    $badge = $item->badge();
    $soon = $item->soon || $item->disabled;
    $name = implode(', ', array_filter([
        $item->label,
        $badge ? ($badge->label ?? $badge->value) : null,
        $item->soon ? __('dashboard.navigation.soon') : null,
    ]));
    $sectionId = 'nav-section-'.\Illuminate\Support\Str::slug(str_replace('.', ' ', $item->key));
    $sectionOpen = $children && ($item->open || $item->current);
    $pills = [
        'neutral' => 'bg-muted text-muted-foreground',
        'primary' => 'bg-primary-soft text-primary-ink',
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'info' => 'bg-info-soft text-info-ink',
    ];
    $dots = ['neutral' => 'bg-muted-foreground', 'primary' => 'bg-primary', 'success' => 'bg-success', 'warning' => 'bg-warning', 'danger' => 'bg-danger', 'info' => 'bg-info'];
    // The current item is styled by data-current, which the sidebar moves by itself after
    // an in-app navigation (the sidebar stays on the page: x-persist).
    $row = \Illuminate\Support\Arr::toCssClasses([
        'sidebar-row group/row data-current:bg-primary-soft data-current:font-medium data-current:text-primary-ink',
        'h-8! text-nav' => $child,
        'not-data-current:hover:bg-subtle not-data-current:hover:text-foreground' => ! ($soon && ! $children),
        'cursor-default text-muted-foreground' => $soon && ! $children,
    ]);
    $tooltip = ['data-tooltip' => $item->label, 'data-tooltip-side' => 'right'];
    $current = $item->current ? ['aria-current' => $item->ariaCurrent(), 'data-current' => true] : [];
@endphp

<li>
    @if ($item->isLink())
        <div class="flex items-center gap-0.5">
            <a href="{{ $item->href }}" aria-label="{{ $name }}" data-nav-key="{{ $item->key }}"
               @if ($item->external) target="_blank" rel="noopener" @else {{ \App\Dashboard\Support\Navigate::attributes($item->href) }} @endif
               {{ (new \Illuminate\View\ComponentAttributeBag([...$current, ...$tooltip]))->class([$row, 'min-w-0 flex-1']) }}>
                @include('partials.navigation.sidebar-item-content')
            </a>
            @if ($children)
                <button type="button" data-section="{{ $item->key }}" x-bind="sectionToggle" aria-controls="{{ $sectionId }}"
                        aria-expanded="{{ $sectionOpen ? 'true' : 'false' }}" aria-label="{{ __('dashboard.navigation.toggle_section', ['section' => $item->label]) }}"
                        class="group/toggle grid size-8 shrink-0 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground rail:hidden">
                    <x-ui.icon name="chevron-down" size="sm" class="-rotate-90 transition-transform duration-fast group-aria-expanded/toggle:rotate-0" />
                </button>
            @endif
        </div>
    @elseif ($children)
        <button type="button" data-section="{{ $item->key }}" x-bind="sectionToggle" aria-controls="{{ $sectionId }}"
                aria-expanded="{{ $sectionOpen ? 'true' : 'false' }}" aria-label="{{ $name }}" data-nav-key="{{ $item->key }}"
                {{ (new \Illuminate\View\ComponentAttributeBag([...$current, ...$tooltip]))->class(['group/toggle', $row]) }}>
            @include('partials.navigation.sidebar-item-content')
            <x-ui.icon name="chevron-down" size="sm" class="-rotate-90 shrink-0 text-muted-foreground transition-transform duration-fast group-aria-expanded/toggle:rotate-0 rail:hidden" />
        </button>
    @else
        {{-- A page that does not exist yet: announced as a dimmed link, not focusable. --}}
        <span role="link" aria-disabled="true" aria-label="{{ $name }}" {{ (new \Illuminate\View\ComponentAttributeBag($tooltip))->class($row) }}>
            @include('partials.navigation.sidebar-item-content')
        </span>
    @endif

    @if ($children)
        <ul id="{{ $sectionId }}" role="list" data-section="{{ $item->key }}" @if ($sectionOpen) data-open @else style="display: none" @endif
            x-show="isOpen($el.dataset.section)" x-collapse
            class="ms-5.25 mt-0.5 space-y-0.5 border-s ps-2 rail:hidden">
            @foreach ($children as $childItem)
                <x-navigation.sidebar.item :item="$childItem" child />
            @endforeach
        </ul>
    @endif
</li>
