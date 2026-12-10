{{-- 419: the form's session expired (CSRF); Livewire requests ask in the confirmation dialog instead (core/request-errors.js). --}}
@if (\App\Site\NotFound::isPublic(request()))
    @include('site.errors.simple', ['code' => 419])
@else
    @include('errors.page', ['code' => 419, 'kind' => 'expired', 'icon' => 'clock', 'tone' => 'warning', 'actions' => ['reload', 'home']])
@endif
