{{-- Ilustrația „Campanii": barele se mută spre ce aduce cereri, la hover. --}}
<div class="sp-ui">
    <span class="sp-ui__label">{{ __('front.visuals.ads.label') }}</span>
    <span class="sp-ui__list">
        @foreach (['Google Search' => [72, 88], 'Meta Ads' => [54, 62], 'TikTok Ads' => [34, 22], 'Retargeting' => [24, 38]] as $name => [$fill, $hover])
            <span>{{ $name }}<span class="meter"><span style="--fill: {{ $fill }}%; --fill-hover: {{ $hover }}%"></span></span></span>
        @endforeach
    </span>
</div>
