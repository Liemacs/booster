{{-- O secțiune doar de citit: câmpurile ei ca etichetă și text (admin.fields.readonly). --}}
@php
    // Secțiunile fără nicio valoare de arătat (previzualizări, traduceri de verificat) nu apar.
    $shown = array_filter($section->fields, static fn ($field): bool => ! in_array($field->type, ['search-preview', 'review'], true));
@endphp

@if ($shown !== [])
    <x-ui.section :title="$section->title" :level="2" :muted="$section->muted">
        <x-data-display.description-list layout="stacked">
            @foreach ($shown as $field)
                @include('admin.fields.readonly', ['field' => $field, 'value' => $state[$field->name] ?? null])
            @endforeach
        </x-data-display.description-list>
    </x-ui.section>
@endif
