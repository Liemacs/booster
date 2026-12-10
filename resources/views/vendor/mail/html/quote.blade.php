{{--
    Textul scris de vizitator, pe panoul piersică. Iese cu escape și pe un singur rând de HTML (rândurile lui
    devin <br>), ca Markdown să nu-l atingă: fără linkuri sau formatare strecurate din formular.
--}}
@props(['label', 'text'])
<table class="panel" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="panel-content">
<p class="panel-label">{{ $label }}</p>
<p class="panel-text">{!! preg_replace('/\R/u', '<br>', e(trim($text))) !!}</p>
</td>
</tr>
</table>
