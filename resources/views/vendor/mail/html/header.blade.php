@props([
    'url',
    'badge' => null,
    'tone' => 'neutral',
])
<tr>
<td class="header" align="center">
<table class="header-inner" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="brand" align="left" valign="middle">
<table cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="brand-mark" width="28" height="28" align="center" valign="middle">S</td>
<td class="brand-name" valign="middle"><a href="{{ $url }}" class="brand-link">Sentosa Mart</a></td>
</tr>
</table>
</td>
@if (filled($badge))
<td class="badge-cell" align="right" valign="middle">
<span class="badge badge-{{ $tone }}">{{ $badge }}</span>
</td>
@endif
</tr>
</table>
</td>
</tr>
