<x-mail::message badge="Laporan gagal" tone="negative">
# {{ $title }}

{{ $intro }}

<x-mail::rows :rows="$rows" />

<x-mail::button :url="$historyUrl" align="left">
Lihat riwayat pengiriman
</x-mail::button>

<x-mail::footnote>
Periode ini tidak dikirim ulang otomatis.
</x-mail::footnote>
</x-mail::message>
