{{-- Ilustrația „Raport": barele cresc, ultima e portocalie. --}}
<div class="sp-ui">
    <span class="sp-ui__label">{{ __('front.visuals.report.label') }}</span>
    <span class="sp-ui__chart">@foreach ([34, 46, 42, 60, 72, 94] as $height)<i style="--h: {{ $height }}%"></i>@endforeach</span>
    <span class="sp-ui__checks">
        @foreach (__('front.visuals.report.lines') as $line)
            <span class="check check--ok">{{ $line }}</span>
        @endforeach
    </span>
</div>
