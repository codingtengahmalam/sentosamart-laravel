@props(['rows'])
<table class="rows" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($rows as $label => $value)
<tr>
<td class="rows-label" align="left">{{ $label }}</td>
<td class="rows-value" align="right">{{ $value }}</td>
</tr>
@endforeach
</table>
