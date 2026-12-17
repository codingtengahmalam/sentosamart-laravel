<x-mail::message :badge="$badge" tone="info">
# {{ $title }}

{{ $intro }}

<x-mail::rows :rows="$rows" />

<x-mail::button :url="$salesPageUrl" align="left">
Telusuri penjualan toko
</x-mail::button>

<x-mail::footnote>
Alert ini dikirim sekali per toko per hari.
</x-mail::footnote>
</x-mail::message>
