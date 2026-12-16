@php
    /**
     * @var array<string, string> $variants
     */
    $variants = [
        'primary' => 'Simpan',
        'secondary' => 'Ekspor',
        'tertiary' => 'Batal',
        'link' => 'Lihat detail',
        'danger' => 'Hapus akun',
    ];
@endphp

<x-design-system.section id="buttons" title="Tombol" description="x-nb.button: lima varian, tiga ukuran, ikon saja, nonaktif, dan sebagai tautan bila diberi href. Tinggi 40px, radius 7px.">
    <div class="flex flex-col gap-6 rounded-lg border border-stroke-primary bg-surface-primary p-6">
        @foreach (['sm' => 'Kecil (sm, 32px)', 'md' => 'Sedang (md, 40px)', 'lg' => 'Besar (lg, 44px)'] as $size => $sizeLabel)
            <x-design-system.example :label="$sizeLabel">
                <div class="flex flex-wrap items-center gap-3">
                    @foreach ($variants as $variant => $text)
                        <x-nb.button :variant="$variant" :size="$size">{{ $text }}</x-nb.button>
                    @endforeach
                    <x-nb.button variant="secondary" :size="$size" icon-only aria-label="Tambah">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    </x-nb.button>
                </div>
            </x-design-system.example>
        @endforeach

        <x-design-system.example label="Nonaktif">
            <div class="flex flex-wrap items-center gap-3">
                @foreach ($variants as $variant => $text)
                    <x-nb.button :variant="$variant" disabled>{{ $text }}</x-nb.button>
                @endforeach
            </div>
        </x-design-system.example>

        <x-design-system.example label="Dengan ikon dan sebagai tautan">
            <div class="flex flex-wrap items-center gap-3">
                <x-nb.button>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    Jadwal baru
                </x-nb.button>
                <x-nb.button variant="secondary" href="#buttons">Tautan sekunder</x-nb.button>
                <x-nb.button variant="link" href="#buttons">Tautan</x-nb.button>
                <x-nb.button variant="secondary" href="#buttons" disabled>Tautan nonaktif</x-nb.button>
                <x-nb.button type="submit" class="w-full sm:w-auto">Kirim (type="submit")</x-nb.button>
            </div>
        </x-design-system.example>

        <p class="text-caption text-content-tertiary">Tekan Tab untuk melihat cincin fokus: 2px stroke-focus dengan jarak 2px.</p>
    </div>
</x-design-system.section>
