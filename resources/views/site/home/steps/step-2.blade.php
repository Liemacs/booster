<span class="panel step2__audit">
    <span class="panel__label">{{ __('front.process.audit.title') }}</span>
    <span class="panel__list">
        @foreach (__('front.process.audit.ok') as $line)
            <span class="check check--ok">{{ $line }}</span>
        @endforeach
        <span class="check check--bad">{{ __('front.process.audit.bad') }}</span>
    </span>
</span>
<span class="cursor-tag step2__cursor"><img src="{{ Vite::asset('resources/images/icons/cursor.svg') }}" alt="" loading="lazy"><span>{{ __('front.process.team') }}</span></span>
