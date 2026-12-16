<x-nb.card :padded="false" class="w-full max-w-120 items-start p-8" data-test="access-denied">
    <span class="flex size-11 items-center justify-center rounded-full bg-surface-tertiary text-content-secondary">
        <x-nb.icon name="lock" :size="22" />
    </span>

    <div class="flex flex-col gap-1.5">
        <x-nb.meta>Akses ditolak</x-nb.meta>
        <h1 class="text-heading-xl tracking-heading text-content-primary">Anda tidak punya akses ke fitur ini</h1>
        <p class="text-body text-content-secondary">
            @if ($roleLabel)
                Fitur ini tidak tersedia untuk peran {{ $roleLabel }}. Minta admin mengubah peran Anda jika perlu.
            @else
                Fitur ini tidak tersedia untuk akun Anda. Minta admin mengubah peran Anda jika perlu.
            @endif
        </p>
    </div>

    <x-nb.button :href="route('dashboard')">Kembali ke Beranda</x-nb.button>
</x-nb.card>
