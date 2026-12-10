{{--
    Planificatorul: patru întrebări, planul se scrie pe loc (resources/js/site/planner.js) și pleacă pe WhatsApp.
    Opțiunile și primul plan stau în lang/{limbă}/front.php, lângă regulile care le folosesc.
--}}
@php($planner = __('front.planner'))

<section class="planner container" id="plan" aria-labelledby="planner-title">
    <div class="planner__head">
        <x-site.section-head id="planner-title" spark="line" :eyebrow="$page->text('planner.eyebrow')" :title="$page->text('planner.title')" :lead="$page->text('planner.lead')" />
        @foreach ($page->lines('planner.questions') as $question)
            <x-site.sticker class="planner__q planner__q--{{ $loop->iteration }}">{{ $question }}</x-site.sticker>
        @endforeach
    </div>

    <div class="planner__grid" data-planner data-whatsapp="{{ \App\Site\SiteUrl::whatsapp() }}">
        <form class="planner__form card-dashed" action="{{ \App\Site\SiteUrl::page('contact') }}">
            @foreach ($planner['choices'] as $name => $choice)
                <fieldset class="choice">
                    <legend>{{ $loop->iteration }}. {{ $choice['label'] }}</legend>
                    <div class="choice__options">
                        @foreach ($choice['options'] as $option)
                            <x-site.chip :$name :value="$option" :checked="$option === $choice['default']" />
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </form>

        <aside class="planner__result card-orange" aria-live="polite" aria-label="{{ $planner['plan'] }}">
            <div class="planner__top">
                <span class="planner__eyebrow">{{ $planner['plan'] }}</span>
                <span class="planner__live">● {{ $planner['live'] }}</span>
            </div>
            <div>
                <p class="planner__label">{{ $planner['channels'] }}</p>
                <ul class="planner__channels" data-plan-channels>
                    @foreach ($planner['first']['channels'] as $channel)
                        <li>{{ $channel }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="planner__label">{{ $planner['steps'] }}</p>
                <ol class="planner__steps" data-plan-steps>
                    @foreach ($planner['first']['steps'] as $step)
                        <li><b>{{ sprintf('%02d', $loop->iteration) }}</b>{{ $step }}</li>
                    @endforeach
                </ol>
            </div>
            <dl class="planner__facts">
                <div><dt>{{ $planner['kpi'] }}</dt><dd data-plan-kpi>{{ $planner['first']['kpi'] }}</dd></div>
                <div><dt>{{ $planner['language'] }}</dt><dd data-plan-lang>{{ $planner['first']['language'] }}</dd></div>
            </dl>
            <x-site.button variant="light" :href="\App\Site\SiteUrl::whatsapp()" external data-plan-send>{{ $planner['send'] }}</x-site.button>
            <p class="planner__note">{{ $page->text('planner.note') }}</p>
        </aside>
    </div>
</section>
