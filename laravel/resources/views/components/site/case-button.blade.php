{{-- Al doilea buton al unui serviciu: spre cazul recomandat sau, fără el, spre toate cazurile. --}}
@props(['case' => null])

<x-site.button variant="ghost" :href="$case ? \App\Site\SiteUrl::to($case) : \App\Site\SiteUrl::page('cases')">{{ $case ? __('front.cases.view', ['client' => $case->client]) : __('front.cases.view_all') }}</x-site.button>
