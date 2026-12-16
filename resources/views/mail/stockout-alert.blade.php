<x-mail::message :badge="$badge" tone="negative">
# {{ $title }}

{{ $intro }}

<x-mail::rows :rows="$rows" />

<x-mail::button :url="$stockPageUrl" align="left">
Lihat stok toko
</x-mail::button>

<x-mail::footnote>
Alert ini tidak dikirim ulang sampai stok terisi lagi.
</x-mail::footnote>
</x-mail::message>
