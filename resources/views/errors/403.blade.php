{{-- 403: the page exists, but not for this account. A reason given to abort(403, '…') is shown instead of the usual one. --}}
@php($reason = isset($exception) && ! in_array($exception->getMessage(), ['', 'Forbidden', 'This action is unauthorized.'], true) ? $exception->getMessage() : null)
@include('errors.page', ['code' => 403, 'kind' => 'forbidden', 'icon' => 'lock', 'tone' => 'warning', 'actions' => ['home', 'back'], 'message' => $reason])
