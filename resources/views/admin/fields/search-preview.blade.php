{{--
    Rezultatul de căutare pe care îl dau titlul și descrierea, în limba principală —
    redesenat în browser pe măsură ce se scrie. Fără meta completate arată ce
    folosește site-ul automat: pentru un element păstrat, valorile calculate de
    model ($seoDefaults); pentru unul nou, câmpurile din care se vor face.
--}}
@php
    $primary = \App\Dashboard\Forms\Translatable::primary();
    $titleFrom = $field->options['title'];
    $descriptionFrom = $field->options['description'];
    $defaults = $seoDefaults ?? null;
@endphp

<div class="max-w-xl space-y-1 rounded-lg border bg-card p-4"
     x-data="{
        locale: @js($primary),
        site: @js(config('app.name')),
        none: @js(__('admin.search_preview.no_description')),
        defaults: @js($defaults),
        plain(html) { const box = document.createElement('div'); box.innerHTML = html ?? ''; return (box.textContent ?? '').replace(/\s+/g, ' ').trim(); },
        get title() {
            return ($wire.state.seo_title?.[this.locale] ?? '').trim()
                || this.defaults?.title
                || this.plain($wire.state[@js($titleFrom)]?.[this.locale])
                || '…';
        },
        get description() {
            return ($wire.state.seo_description?.[this.locale] ?? '').trim()
                || this.defaults?.description
                || this.plain($wire.state[@js($descriptionFrom)]?.[this.locale]).slice(0, 158)
                || this.none;
        },
     }">
    <p class="text-xs font-medium text-muted-foreground">{{ __('admin.search_preview.title') }}</p>
    <p class="flex min-w-0 items-center gap-2 text-xs text-muted-foreground">
        <x-ui.icon name="globe" size="xs" />
        <span class="truncate">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</span>
    </p>
    <p class="truncate text-base font-medium text-primary-ink" x-text="title"></p>
    <p class="line-clamp-2 text-sm text-muted-foreground" x-text="description"></p>
</div>
