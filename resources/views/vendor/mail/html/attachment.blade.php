@props(['name', 'meta' => null])
<table class="attachment" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="attachment-name" align="left">{{ $name }}</td>
@if (filled($meta))
<td class="attachment-meta" align="right">{{ $meta }}</td>
@endif
</tr>
</table>
