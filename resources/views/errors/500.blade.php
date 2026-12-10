{{-- 500: something broke on the server (with APP_DEBUG the framework shows the details instead). --}}
@if (\App\Site\NotFound::isPublic(request()))
    @include('site.errors.simple', ['code' => 500])
@else
    @include('errors.page', ['code' => 500, 'kind' => 'server', 'icon' => 'alert-triangle', 'tone' => 'danger', 'actions' => ['retry', 'home']])
@endif
