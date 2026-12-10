{{-- 404: no page at this address. --}}
@include('errors.page', ['code' => 404, 'kind' => 'not_found', 'icon' => 'search', 'actions' => ['home', 'back']])
