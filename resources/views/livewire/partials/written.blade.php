{{-- The languages a text is written in (filled) and still missing (dashed) — an article, a page. Vars: $written (locale → bool). --}}
<span class="inline-flex shrink-0 items-center gap-0.5">
    @foreach ($written as $locale => $done)
        <span @class([
            'inline-grid h-4 min-w-6 place-items-center rounded-xs px-1 text-4xs font-semibold uppercase',
            'bg-primary-soft text-primary-ink' => $done,
            'border border-dashed border-border text-muted-foreground' => ! $done,
        ])>{{ $locale }}<span class="sr-only">: {{ $done ? __('blog.posts.translation_done') : __('blog.posts.translation_missing') }}</span></span>
    @endforeach
</span>
