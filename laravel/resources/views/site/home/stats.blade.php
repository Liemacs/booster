{{-- Cifrele: carduri care se înclină la hover. Primul are avatarele, ultimul camera 3D. --}}
@php
    $items = $page->rows('stats.items');
    $looks = [['stat--cream', 'spark--olive'], ['stat--peach', ''], ['stat--amber', 'spark--yellow']];
    $avatars = ['avatars/avatar-1' => '#fce7c8', 'avatars/avatar-2' => '#b1c29e', 'avatars/avatar-3' => '#fada7a', 'avatars/avatar-4' => '#f0a04b', 'creators/paul-tears' => '#e1eacd'];
@endphp

@if ($items)
    <section class="stats container" aria-label="{{ __('front.stats') }}">
        <div class="stats__grid">
            @foreach ($items as $item)
                @php([$tone, $spark] = $looks[$loop->index] ?? $looks[1])
                <article class="stat {{ $tone }}">
                    <p class="stat__value">
                        @if ($loop->first)
                            <span>{{ $item['value'] ?? '' }}</span>
                            <span class="avatars" aria-hidden="true">
                                @foreach ($avatars as $name => $background)
                                    <span style="--bg:{{ $background }}"><x-site.img :$name :width="34" /></span>
                                @endforeach
                            </span>
                        @else
                            {{ $item['value'] ?? '' }}
                        @endif
                    </p>
                    <div>
                        <h2 class="stat__title spark {{ $spark }}">{{ $item['title'] ?? '' }}</h2>
                        <p class="stat__text">{{ $item['text'] ?? '' }}</p>
                    </div>
                </article>
            @endforeach
            <x-site.img name="icons/video-camera" class="stats__camera" :width="149" :height="149" />
        </div>
    </section>
@endif
