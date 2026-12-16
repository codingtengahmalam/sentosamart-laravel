<x-mail::message :badge="$badge" tone="warning">
# {{ $title }}

{{ $intro }}

<x-mail::rows :rows="$rows" />

<x-mail::button :url="$dataStatusPageUrl" align="left">
Lihat status data toko
</x-mail::button>

<x-mail::footnote>
Alert ini tidak dikirim ulang sampai data toko masuk lagi.
</x-mail::footnote>
</x-mail::message>
