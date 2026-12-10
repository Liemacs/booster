{{-- „Nu mai cauți trei furnizori": fotografia cu carduri și stickere. Apare doar cu „Se vede pe site" pornit în admin. --}}
<section class="system container" id="sistem" aria-labelledby="system-title">
    <x-site.section-head id="system-title" wide spark="line" :eyebrow="$page->text('system.eyebrow')" :title="$page->text('system.title')" :lead="$page->text('system.lead')">
        <x-site.button :href="\App\Site\SiteUrl::page('services')">{{ $page->text('system.button') }}</x-site.button>
    </x-site.section-head>

    <div class="system__stage">
        <div class="system__visual" aria-hidden="true">
            <span class="system__base"></span>
            <x-site.img name="icons/fire" class="system__fire" :width="160" />
            <span class="system__photo"><x-site.img name="photos/customer" sizes="(max-width: 767px) 90vw, 760px" /></span>
            <x-site.memoji-card name="paul-party" label="Meta Ads" class="system__post system__post--a" />
            <x-site.memoji-card name="fist" label="TikTok Ads" class="system__post system__post--b" />
            <x-site.memoji-card name="wave" label="Google Ads" class="system__post system__post--c" />
        </div>

        <ol class="system__steps">
            @foreach ($page->rows('system.steps') as $step)
                <li class="sticker sticker--step system__step system__step--{{ $loop->iteration }}"><span>{{ sprintf('%02d', $loop->iteration) }} · {{ $step['label'] ?? '' }}</span>{{ $step['text'] ?? '' }}</li>
            @endforeach
        </ol>
    </div>
</section>
