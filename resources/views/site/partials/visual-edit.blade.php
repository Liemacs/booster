{{--
    Modul de editare pe pagină (App\Site\VisualEdit): textele notate pe pagină, semnele lor și textele
    interfeței, pentru resources/js/site/visual-edit.js. Doar pentru echipă, doar cu „?editare”.
--}}
@php
    $edit = app(\App\Site\VisualEdit::class);
    $editData = [
        'signs' => $edit::signs(),
        'entries' => $edit->entries(),
        'endpoint' => route('visual-edit.save'),
        'endpoints' => ['pick' => route('visual-edit.pick'), 'image' => route('visual-edit.image'), 'media' => route('visual-edit.media')],
        'choices' => $edit->choices(),
        'locales' => \App\Support\Locales::options(),
        'primary' => \App\Support\Locales::default(),
        'csrf' => csrf_token(),
        'query' => $edit::QUERY,
        'exit' => url()->current(),
        'texts' => __('admin.visual'),
    ];
@endphp
{{-- Pictogramele dintre care se alege (pătrățelele panoului le folosesc cu <use>). --}}
{{ \App\Site\Svg::symbols($edit->icons(), 'site-icon-') }}
<script type="application/json" id="visual-edit-data" nonce="{{ Vite::cspNonce() }}">{!! json_encode($editData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
