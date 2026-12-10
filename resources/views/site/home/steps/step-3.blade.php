<span class="panel-stack step3__plan">
    @foreach (range(1, 3) as $copy)
        <span class="panel panel--glass">
            <span class="panel__head"><span class="panel__label">{{ __('front.process.plan.label') }}</span><span class="panel__value">{{ __('front.process.plan.value') }}</span></span>
            <span class="meter"><span style="--fill: 62%"></span></span>
        </span>
    @endforeach
</span>
