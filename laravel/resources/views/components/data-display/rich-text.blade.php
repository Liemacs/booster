{{--
    Rich text — shows HTML written with <x-forms.rich-editor>, cleaned
    against the same schema on the way out (safe even for old or imported
    content).

    <x-data-display.rich-text :html="$post->body" schema="full" />

    Props: html, schema (basic | full, default full).
--}}
@props([
    'html' => '',
    'schema' => 'full',
])

<div {{ $attributes->class('rich-text') }}>{!! \App\Dashboard\Editor\EditorSchema::preset($schema)->sanitize($html) !!}</div>
