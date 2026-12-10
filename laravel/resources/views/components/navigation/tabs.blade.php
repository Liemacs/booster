{{--
    Tabs — switch between panels of one page, or between sibling pages.

    <x-navigation.tabs wire:model.live="tab" :tabs="[
        'overview' => 'Overview',
        'activity' => ['label' => 'Activity', 'badge' => 3],
        'billing' => ['label' => 'Billing', 'dot' => 'warning', 'dot-label' => 'Payment due'],
    ]">
        <x-navigation.tab-panel name="overview">…</x-navigation.tab-panel>
        <x-navigation.tab-panel name="activity">…</x-navigation.tab-panel>
        <x-navigation.tab-panel name="billing">…</x-navigation.tab-panel>
    </x-navigation.tabs>

    <x-navigation.tabs variant="pills" url="view" :tabs="…">…</x-navigation.tabs>   ?view=… keeps the tab

    <x-navigation.tabs label="Users" selected="roles" :tabs="[
        'users' => ['label' => 'Users', 'href' => route('users.index')],
        'roles' => ['label' => 'Roles', 'href' => route('roles.index')],
    ]" />                                                   link tabs: navigation between pages

    Props
      tabs       name => label, or name => [label, icon, badge, dot (tone), dot-label, disabled, href]
      selected   initial tab without a model (default: the first)
      variant    underline (default) | pills (a segmented control in a card)
      url        query-string key that keeps the selected tab
      label      accessible name of the tab list
      full       tabs share the width equally
    Bound with wire:model / x-model. Indicators are read by screen readers
    too: a dot's label, a badge's number.
--}}
@props([
    'tabs' => [],
    'selected' => null,
    'variant' => 'underline',
    'url' => null,
    'label' => null,
    'full' => false,
])

@php
    $items = collect($tabs)->map(fn ($tab) => is_array($tab) ? $tab : ['label' => $tab])->all();
    $initial = $selected ?? array_key_first($items);
    $links = collect($items)->contains(fn ($tab) => isset($tab['href']));
    $pills = $variant === 'pills';
    $dots = [
        'primary' => 'bg-primary', 'success' => 'bg-success', 'warning' => 'bg-warning',
        'danger' => 'bg-danger', 'info' => 'bg-info', 'neutral' => 'bg-muted-foreground',
    ];
    $tabClass = $pills
        ? 'relative z-10 inline-flex h-8 items-center justify-center gap-2 whitespace-nowrap rounded-md px-3 text-sm font-medium text-muted-foreground transition-colors duration-fast hover:text-foreground aria-selected:text-foreground aria-[current=page]:text-foreground disabled:pointer-events-none disabled:opacity-50'
        : 'relative inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap px-3 text-sm font-medium text-muted-foreground transition-colors duration-fast hover:text-foreground aria-selected:text-foreground aria-[current=page]:text-foreground disabled:pointer-events-none disabled:opacity-50';
@endphp

<div x-data="tabs" x-modelable="selected" x-id="['tabs']" data-selected="{{ $initial }}"
     @if ($url) data-url="{{ $url }}" @endif @if ($links) data-links @endif
     {{ $attributes }}>
    <{{ $links ? 'nav' : 'div' }} @if ($links && $label) aria-label="{{ $label }}" @endif @class(['relative', 'inline-flex max-w-full rounded-lg border bg-muted p-1' => $pills, 'border-b' => ! $pills, 'flex w-full' => $pills && $full])>
        <div x-ref="list" @unless ($links) role="tablist" @if ($label) aria-label="{{ $label }}" @endif @endunless
             class="relative flex min-w-0 flex-1 overflow-x-auto scrollbar-none">
            <span aria-hidden="true" x-bind:style="indicatorStyle" x-bind:data-placed="indicatorAttr"
                  @class([
                      'pointer-events-none absolute left-0 data-placed:transition-[transform,width] data-placed:duration-glide data-placed:ease-out',
                      'inset-y-0 rounded-md bg-card shadow-xs' => $pills,
                      'bottom-0 h-0.5 rounded-full bg-primary' => ! $pills,
                  ])></span>

            @foreach ($items as $name => $tab)
                @php
                    $isInitial = (string) $name === (string) $initial;
                    // Server-rendered state, so the right tab shows before Alpine starts.
                    $tabAttributes = new \Illuminate\View\ComponentAttributeBag(array_filter($links ? [
                        'href' => $tab['href'],
                        'aria-current' => $isInitial ? 'page' : null,
                    ] : [
                        'type' => 'button',
                        'role' => 'tab',
                        'x-bind' => 'tab',
                        'aria-selected' => $isInitial ? 'true' : 'false',
                        'tabindex' => $isInitial ? '0' : '-1',
                        'disabled' => $tab['disabled'] ?? false,
                    ], fn ($value) => $value !== null && $value !== false));
                @endphp
                <{{ $links ? 'a' : 'button' }} data-tab="{{ $name }}" {{ $tabAttributes->class([$tabClass, 'flex-1' => $full]) }}>
                    @if ($tab['icon'] ?? null)
                        <x-ui.icon :name="$tab['icon']" size="sm" />
                    @endif
                    <span>{{ $tab['label'] }}</span>
                    @if (isset($tab['badge']) && $tab['badge'] !== null && $tab['badge'] !== 0)
                        <x-ui.badge size="sm" :tone="$tab['badge-tone'] ?? 'neutral'" class="tabular-nums">{{ is_int($tab['badge']) ? \App\Dashboard\Support\Format::number($tab['badge']) : $tab['badge'] }}</x-ui.badge>
                    @endif
                    @if ($tab['dot'] ?? null)
                        <span aria-hidden="true" @class(['size-1.5 rounded-full', $dots[$tab['dot']] ?? $dots['primary']])></span>
                        <span class="sr-only">({{ $tab['dot-label'] ?? $tab['dot'] }})</span>
                    @endif
                </{{ $links ? 'a' : 'button' }}>
            @endforeach
        </div>
    </{{ $links ? 'nav' : 'div' }}>

    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
