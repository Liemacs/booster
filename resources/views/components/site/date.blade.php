{{-- O dată scrisă în limba paginii: „14 octombrie 2026". --}}
@props(['date'])
<time datetime="{{ $date->toDateString() }}">{{ $date->isoFormat('D MMMM YYYY') }}</time>