{{-- Antetul emailurilor: logo-ul Booster.md în PNG (Gmail și Outlook nu afișează SVG), cu link spre site. --}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ rtrim(config('app.url'), '/') }}/mail/logo-booster.png" class="logo" width="152" height="33" alt="{{ config('app.name') }}">
</a>
</td>
</tr>
