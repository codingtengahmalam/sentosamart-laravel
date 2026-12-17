@php
    use App\Enums\Role;
    use App\Support\Format;

    $roleTone = fn (Role $role): string => match ($role) {
        Role::Admin => 'brand',
        Role::BiLead => 'info',
        default => 'neutral',
    };
    $assignmentLabel = fn ($user): string => match ($user->role) {
        Role::RegionalManager => 'Wilayah '.($user->assignedRegion?->name ?? '–'),
        Role::StoreManager => $user->assignedStore?->name ?? '–',
        default => 'Semua toko',
    };
    $alertEmails = fn (Role $role): string => match ($role) {
        Role::RegionalManager => 'Stok habis, penjualan turun',
        Role::BiLead => 'Data toko telat',
        default => 'Tidak ada',
    };
    $users = $this->users;
    $selected = $this->selectedUser;
@endphp

<div class="flex flex-col gap-4">
    <x-nb.page-header title="Pengguna" meta="Peran, penugasan dan akses back office">
        <x-slot:actions>
            <x-nb.button wire:click="openCreateModal" data-test="create-user-button">
                <x-nb.icon name="plus" :size="16" />
                Tambah pengguna
            </x-nb.button>
        </x-slot:actions>
    </x-nb.page-header>

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <x-nb.table caption="Pengguna dengan akses" min-width="720">
            <x-slot:head>
                <tr>
                    <x-nb.table.th>Nama</x-nb.table.th>
                    <x-nb.table.th>Peran</x-nb.table.th>
                    <x-nb.table.th>Penugasan</x-nb.table.th>
                    <x-nb.table.th>Email alert</x-nb.table.th>
                    <x-nb.table.th>Status</x-nb.table.th>
                    <x-nb.table.th><span class="sr-only">Aksi</span></x-nb.table.th>
                </tr>
            </x-slot:head>

            @foreach ($users as $user)
                <x-nb.table.tr :selected="$user->id === $selectedUserId" wire:key="user-{{ $user->id }}">
                    <x-nb.table.th scope="row">
                        <span class="block">{{ $user->name }}</span>
                        <x-nb.meta class="font-normal break-all">{{ $user->email }}</x-nb.meta>
                    </x-nb.table.th>
                    <x-nb.table.td><x-nb.badge :tone="$roleTone($user->role)">{{ $user->role->label() }}</x-nb.badge></x-nb.table.td>
                    <x-nb.table.td>{{ $assignmentLabel($user) }}</x-nb.table.td>
                    <x-nb.table.td @class(['text-content-tertiary' => $alertEmails($user->role) === 'Tidak ada'])>{{ $alertEmails($user->role) }}</x-nb.table.td>
                    <x-nb.table.td>
                        @if ($user->isDisabled())
                            <x-nb.badge tone="negative">Nonaktif</x-nb.badge>
                        @else
                            <x-nb.badge tone="positive">Aktif</x-nb.badge>
                        @endif
                        <x-nb.meta class="mt-1 whitespace-nowrap">
                            @if ($user->last_visited_at)
                                Terakhir {{ Format::date($user->last_visited_at) }}, {{ Format::time($user->last_visited_at) }}
                            @else
                                Belum pernah berkunjung
                            @endif
                        </x-nb.meta>
                    </x-nb.table.td>
                    <x-nb.table.td class="text-right">
                        <x-nb.button variant="link" size="sm" wire:click="selectUser({{ $user->id }})" aria-label="Atur {{ $user->name }}">Atur</x-nb.button>
                    </x-nb.table.td>
                </x-nb.table.tr>
            @endforeach

            <x-slot:footer>{{ Format::integer($users->count()) }} pengguna</x-slot:footer>
        </x-nb.table>

        <x-nb.card>
            @if ($selected === null)
                <x-nb.empty-state
                    icon="user"
                    title="Pilih pengguna"
                    description="Pilih Atur pada baris pengguna untuk mengubah peran, penugasan dan akses."
                />
            @else
                <div class="flex items-center gap-3" wire:key="panel-{{ $selected->id }}">
                    <x-nb.avatar :name="$selected->name" :size="40" />
                    <div class="flex min-w-0 flex-col">
                        <span class="truncate text-heading-sm text-content-primary">{{ $selected->name }}</span>
                        <x-nb.meta class="truncate">{{ $selected->email }}</x-nb.meta>
                    </div>
                    @if ($selected->isDisabled())
                        <x-nb.badge tone="negative" class="ml-auto">Nonaktif</x-nb.badge>
                    @endif
                </div>

                @can('changeRole', $selected)
                    <form wire:submit="saveAssignment" class="flex flex-col gap-4">
                        <x-nb.field label="Peran" for="assignment-role" name="assignment.role">
                            <x-nb.select id="assignment-role" wire:model.live="assignment.role">
                                @foreach (Role::cases() as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </x-nb.select>
                        </x-nb.field>

                        @if ($assignment['role'] === Role::RegionalManager->value)
                            <x-nb.field label="Wilayah" for="assignment-region" name="assignment.assigned_region_id" required help="Menerima alert stok habis dan penjualan turun untuk wilayah ini.">
                                <x-nb.select id="assignment-region" wire:model="assignment.assigned_region_id">
                                    <option value="">Pilih wilayah</option>
                                    @foreach ($this->regions as $region)
                                        <option value="{{ $region->id }}" wire:key="assignment-region-{{ $region->id }}">{{ $region->name }}</option>
                                    @endforeach
                                </x-nb.select>
                            </x-nb.field>
                        @elseif ($assignment['role'] === Role::StoreManager->value)
                            <x-nb.field label="Toko" for="assignment-store" name="assignment.assigned_store_id" required help="Dasbor terbuka pada toko ini.">
                                <x-nb.select id="assignment-store" wire:model="assignment.assigned_store_id">
                                    <option value="">Pilih toko</option>
                                    @foreach ($this->stores as $store)
                                        <option value="{{ $store->id }}" wire:key="assignment-store-{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </x-nb.select>
                            </x-nb.field>
                        @endif

                        <div>
                            <x-nb.button type="submit">Simpan</x-nb.button>
                        </div>
                    </form>
                @else
                    <x-nb.alert tone="info">Anda tidak bisa mengubah peran atau mencabut akses akun Anda sendiri.</x-nb.alert>
                @endcan

                <div class="flex flex-wrap gap-2 border-t border-stroke-primary pt-4">
                    @can('resendInvitation', $selected)
                        <x-nb.button variant="secondary" size="sm" wire:click="resendInvitation">
                            Kirim ulang undangan
                        </x-nb.button>
                    @endcan

                    @if ($selected->isDisabled())
                        @can('enable', $selected)
                            <x-nb.button variant="secondary" size="sm" wire:click="enable">Aktifkan kembali</x-nb.button>
                        @endcan
                    @else
                        @can('disable', $selected)
                            <flux:modal.trigger name="confirm-disable-user">
                                <x-nb.button variant="secondary" size="sm">Cabut akses</x-nb.button>
                            </flux:modal.trigger>
                        @endcan
                    @endif
                </div>
            @endif
        </x-nb.card>
    </div>

    <x-nb.modal
        name="create-user"
        title="Tambah pengguna"
        description="Pengguna menerima email berisi tautan untuk mengatur kata sandinya sendiri."
    >
        <form id="create-user-form" wire:submit="createUser" class="flex flex-col gap-4">
            <x-nb.field label="Nama" for="new-user-name" name="newUser.name" required>
                <x-nb.input id="new-user-name" wire:model="newUser.name" autocomplete="off" />
            </x-nb.field>

            <x-nb.field label="Email" for="new-user-email" name="newUser.email" required>
                <x-nb.input id="new-user-email" type="email" wire:model="newUser.email" autocomplete="off" />
            </x-nb.field>

            <x-nb.field label="Peran" for="new-user-role" name="newUser.role" required>
                <x-nb.select id="new-user-role" wire:model.live="newUser.role">
                    @foreach (Role::cases() as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </x-nb.select>
            </x-nb.field>

            @if ($newUser['role'] === Role::RegionalManager->value)
                <x-nb.field label="Wilayah" for="new-user-region" name="newUser.assigned_region_id" required help="Menerima alert stok habis dan penjualan turun untuk wilayah ini.">
                    <x-nb.select id="new-user-region" wire:model="newUser.assigned_region_id">
                        <option value="">Pilih wilayah</option>
                        @foreach ($this->regions as $region)
                            <option value="{{ $region->id }}" wire:key="new-user-region-{{ $region->id }}">{{ $region->name }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @elseif ($newUser['role'] === Role::StoreManager->value)
                <x-nb.field label="Toko" for="new-user-store" name="newUser.assigned_store_id" required help="Dasbor terbuka pada toko ini.">
                    <x-nb.select id="new-user-store" wire:model="newUser.assigned_store_id">
                        <option value="">Pilih toko</option>
                        @foreach ($this->stores as $store)
                            <option value="{{ $store->id }}" wire:key="new-user-store-{{ $store->id }}">{{ $store->name }}</option>
                        @endforeach
                    </x-nb.select>
                </x-nb.field>
            @endif
        </form>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button type="submit" form="create-user-form" data-test="confirm-create-user-button">Buat dan kirim undangan</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>

    @if ($selected)
        <x-nb.modal
            name="confirm-disable-user"
            title="Cabut akses {{ $selected->name }}?"
            description="Pengguna langsung keluar dan tidak bisa masuk lagi sampai aksesnya diaktifkan kembali. Riwayatnya tetap tersimpan."
        >
            <x-slot:footer>
                <flux:modal.close>
                    <x-nb.button variant="secondary">Batal</x-nb.button>
                </flux:modal.close>
                <x-nb.button variant="danger" wire:click="disable">Cabut akses</x-nb.button>
            </x-slot:footer>
        </x-nb.modal>
    @endif
</div>
