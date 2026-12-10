{{-- 503: maintenance (php artisan down). --}}
@if (\App\Site\NotFound::isPublic(request()))
    @include('site.errors.simple', ['code' => 503])
@else
    @include('errors.page', ['code' => 503, 'kind' => 'maintenance', 'icon' => 'settings', 'actions' => ['retry']])
@endif
