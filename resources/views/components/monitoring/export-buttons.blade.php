{{-- links: list of [label, href] from FiltersSalesByLocation::exportLinks(): only the formats the table can be downloaded in. --}}
@props([
    'links' => [],
])

@if ($links !== [])
    <div role="group" aria-label="Unduh tabel" {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
        @foreach ($links as $link)
            <x-nb.button variant="secondary" size="sm" :href="$link['href']">
                <x-nb.icon name="file" :size="16" />
                <span><span class="sr-only">Unduh </span>{{ $link['label'] }}</span>
            </x-nb.button>
        @endforeach
    </div>
@endif
