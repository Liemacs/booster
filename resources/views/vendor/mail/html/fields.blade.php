{{--
    Datele din formular, rând cu rând: eticheta la stânga, răspunsul la dreapta, cu link dacă are unul (tel:, mailto:).
    Rândurile ies cu escape, fără rânduri goale între ele: Markdown lasă blocul HTML neatins, deci ce a scris
    vizitatorul nu devine niciodată link sau formatare.
    @param list<array{label: string, value: string, url?: string|null}> $rows
--}}
@props(['rows'])
@php($last = array_key_last($rows))
<table class="fields" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($rows as $index => $row)
<tr>
<td class="fields-label{{ $index === $last ? ' fields-last' : '' }}">{{ $row['label'] }}</td>
<td class="fields-value{{ $index === $last ? ' fields-last' : '' }}">{!! filled($row['url'] ?? null) ? '<a href="'.e($row['url']).'">'.e($row['value']).'</a>' : e($row['value']) !!}</td>
</tr>
@endforeach
</table>
