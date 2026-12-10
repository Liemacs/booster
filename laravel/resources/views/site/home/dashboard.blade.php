{{-- „Tot marketingul, într-un loc": taburi și trei carduri. Datele taburilor (front.dashboard) sunt și ale scriptului. --}}
@php
    $tabs = __('front.dashboard.tabs');
    $first = $tabs[0];
@endphp

<section class="dashboard container" aria-labelledby="dashboard-title" data-dashboard="{{ json_encode($tabs, JSON_UNESCAPED_UNICODE) }}">
    <x-site.section-head id="dashboard-title" spark="spark--end" :eyebrow="$page->text('dashboard.eyebrow')" :title="$page->text('dashboard.title')" :lead="$page->text('dashboard.lead')">
        <div class="tabs" role="tablist" aria-label="{{ __('front.dashboard.label') }}" data-tabs>
            @foreach ($tabs as $tab)
                <button class="tab" type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="dashboard-panel" @unless ($loop->first) tabindex="-1" @endunless>{{ $tab['aTitle'] }}</button>
            @endforeach
        </div>
    </x-site.section-head>

    <div class="dashboard__cards" id="dashboard-panel" role="tabpanel" aria-live="polite" aria-label="{{ __('front.dashboard.label') }}">
        <article class="board card-dashed">
            <h3 class="board__head">
                <x-site.icon-tile icon="campaign" />
                <span data-tab-a-title>{{ $first['aTitle'] }}</span>
            </h3>
            <dl class="board__rows spark spark--row spark--amber" data-tab-a-rows>
                @foreach ($first['aRows'] as $row)
                    <div><dt>{{ $row['label'] }}</dt><dd>@if ($row['badge'] ?? false)<span class="badge">{{ $row['value'] }}</span>@else{{ $row['value'] }}@endif</dd></div>
                @endforeach
            </dl>
        </article>

        <article class="board card-orange">
            <h3 class="board__head board__head--light">
                <img class="board__icon" src="{{ Vite::asset('resources/images/icons/budget.svg') }}" width="50" height="50" alt="" loading="lazy">
                <span data-tab-b-title>{{ $first['bTitle'] }}</span>
            </h3>
            <div class="board__money">
                <p class="board__big" data-tab-b-big>{{ $first['bBig'] }}</p>
                <p class="board__note" data-tab-b-note>{{ $first['bNote'] }}</p>
                <span class="meter meter--dark"><span data-tab-b-bar style="width: {{ $first['bw'] }}%"></span></span>
            </div>
        </article>

        <article class="board board--peach">
            <h3 class="board__head">
                <x-site.icon-tile icon="next" />
                <span>{{ __('front.dashboard.next') }}</span>
            </h3>
            <dl class="board__rows spark spark--row spark--olive">
                <div><dt>{{ __('front.dashboard.step') }}</dt><dd data-tab-next>{{ $first['next'] }}</dd></div>
                <div><dt>{{ __('front.dashboard.due') }}</dt><dd data-tab-when>{{ $first['when'] }}</dd></div>
            </dl>
            <p class="board__owner">{{ __('front.dashboard.owner') }}</p>
        </article>
    </div>
</section>
