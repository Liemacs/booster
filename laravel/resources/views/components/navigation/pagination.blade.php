{{--
    Pagination — "Rows per page", "26–50 of 250" and the pages
    (1 … 4 5 6 … 20), for any Laravel paginator.

    Livewire (WithPagination): buttons call gotoPage / previousPage / nextPage;
    the component's own state (filters with #[Url]) stays as it is.
        <x-navigation.pagination :paginator="$invoices" wire:model.live="perPage" scroll-to="#invoices" />

    Classic pages: links; the current query string (filters, sort) is kept.
        <x-navigation.pagination :paginator="$invoices" />
        {{ $invoices->links() }}  — resources/views/vendor/pagination uses this component too

    Props
      paginator          LengthAwarePaginator (numbers, total) or Paginator (previous / next)
      per-page-options   choices for the rows-per-page select (shown when wire:model is given)
      side               pages on each side of the current one (default 1)
      scroll-to          CSS selector brought into view after a page change (Livewire)
      label              accessible name, when a page has more than one (default "Pagination")
--}}
@props([
    'paginator',
    'perPageOptions' => [10, 25, 50, 100],
    'side' => 1,
    'scrollTo' => null,
    'label' => null,
])

@use('App\Dashboard\Support\Format')

@php
    $livewire = \Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent();
    $pageName = $paginator->getPageName();
    $lengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;

    if (! $livewire) {
        $paginator->appends(request()->except($pageName));
    }

    $current = $paginator->currentPage();
    $last = $lengthAware ? $paginator->lastPage() : null;
    $pages = $lengthAware ? \App\Dashboard\Support\PageWindow::make($current, $last, $side) : [];
    $perPageModel = \App\Dashboard\Forms\Field::model($attributes);

    $item = 'grid h-control-sm min-w-control-sm place-items-center rounded-md px-2 tabular-nums transition-colors duration-fast';
    $idle = $item.' text-foreground hover:bg-subtle';
    $disabled = $item.' pointer-events-none text-muted-foreground/50';
@endphp

@if ($paginator->hasPages() || $perPageModel)
    <nav aria-label="{{ $label ?? __('dashboard.navigation.pagination') }}"
         @if ($scrollTo) x-data="pagination" data-scroll-to="{{ $scrollTo }}" @endif
         {{ $attributes->whereDoesntStartWith('wire:model')->class('flex flex-wrap items-center justify-between gap-x-6 gap-y-3 text-sm') }}>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-muted-foreground">
            @if ($perPageModel)
                <x-micro.select-menu :label="__('dashboard.navigation.rows_per_page')" label-position="outside" :value="$paginator->perPage()"
                                     :options="array_combine($perPageOptions, $perPageOptions)" :attributes="$attributes->whereStartsWith('wire:model')" />
            @endif

            @if ($lengthAware && $paginator->total() > 0)
                <p class="tabular-nums">
                    {{ __($paginator->firstItem() === $paginator->lastItem() ? 'dashboard.navigation.showing_one' : 'dashboard.navigation.showing', ['from' => Format::number($paginator->firstItem()), 'to' => Format::number($paginator->lastItem()), 'total' => Format::number($paginator->total())]) }}
                </p>
            @endif
        </div>

        @if ($paginator->hasPages())
            <div class="flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="{{ $disabled }}" aria-hidden="true"><x-ui.icon name="chevron-left" size="sm" /></span>
                @elseif ($livewire)
                    <button type="button" wire:click="previousPage('{{ $pageName }}')" @if ($scrollTo) x-on:click="scroll" @endif
                            aria-label="{{ __('dashboard.navigation.previous') }}" class="{{ $idle }}"><x-ui.icon name="chevron-left" size="sm" /></button>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('dashboard.navigation.previous') }}" class="{{ $idle }}"><x-ui.icon name="chevron-left" size="sm" /></a>
                @endif

                @if ($lengthAware)
                    <span class="px-2 tabular-nums text-muted-foreground sm:hidden">{{ __('dashboard.navigation.page_of', ['page' => $current, 'last' => $last]) }}</span>
                    <ol class="hidden items-center gap-1 sm:flex">
                        @foreach ($pages as $page)
                            <li>
                                @if ($page === null)
                                    <span class="{{ $item }} text-muted-foreground" aria-hidden="true">…</span>
                                @elseif ($page === $current)
                                    <span aria-current="page" class="{{ $item }} bg-primary font-medium text-primary-foreground">{{ $page }}</span>
                                @elseif ($livewire)
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" @if ($scrollTo) x-on:click="scroll" @endif
                                            aria-label="{{ __('dashboard.navigation.go_to_page', ['page' => $page]) }}" class="{{ $idle }}">{{ $page }}</button>
                                @else
                                    <a href="{{ $paginator->url($page) }}" aria-label="{{ __('dashboard.navigation.go_to_page', ['page' => $page]) }}" class="{{ $idle }}">{{ $page }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <span class="px-2 tabular-nums text-muted-foreground">{{ __('dashboard.navigation.page', ['page' => $current]) }}</span>
                @endif

                @if (! $paginator->hasMorePages())
                    <span class="{{ $disabled }}" aria-hidden="true"><x-ui.icon name="chevron-right" size="sm" /></span>
                @elseif ($livewire)
                    <button type="button" wire:click="nextPage('{{ $pageName }}')" @if ($scrollTo) x-on:click="scroll" @endif
                            aria-label="{{ __('dashboard.navigation.next') }}" class="{{ $idle }}"><x-ui.icon name="chevron-right" size="sm" /></button>
                @else
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('dashboard.navigation.next') }}" class="{{ $idle }}"><x-ui.icon name="chevron-right" size="sm" /></a>
                @endif
            </div>
        @endif
    </nav>
@endif
