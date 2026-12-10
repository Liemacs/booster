{{-- Ilustrația „Etape CRM": drumul unei cereri. --}}
<div class="sp-ui">
    <span class="sp-ui__label">{{ __('front.visuals.crm.label') }}</span>
    <span class="sp-ui__stages">
        @foreach (__('front.visuals.crm.stages') as $stage)
            <span style="--in: {{ $loop->index }}">{{ $stage }}</span>
        @endforeach
    </span>
</div>
