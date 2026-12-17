<x-mail::message badge="Laporan terjadwal" tone="brand">
# {{ $title }}

{{ $intro }}

<x-mail::rows :rows="$rows" />

<x-mail::attachment :name="$fileName" :meta="$fileSize" />

<x-mail::button :url="$reportsUrl" align="left">
Buka di modul
</x-mail::button>

<x-mail::footnote>
Jadwal: {{ $schedule }}. Ubah atau hentikan di menu Laporan.
</x-mail::footnote>
</x-mail::message>
