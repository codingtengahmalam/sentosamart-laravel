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

    <flux:table caption="Pengguna dengan akses" min-width="720">
        <flux:table.columns>
            <flux:table.column>Nama</flux:table.column>
            <flux:table.column>Peran</flux:table.column>
            <flux:table.column>Penugasan</flux:table.column>
            <flux:table.column>Email alert</flux:table.column>
            <flux:table.column>Status</flux:table.column>
            <flux:table.column><span class="sr-only">Aksi</span></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->userPage as $user)
                <flux:table.row :key="$user->id" :selected="$user->id === $selectedUserId">
                    <flux:table.cell header>
                        <span class="block">{{ $user->name }}</span>
                        <x-nb.meta class="font-normal break-all">{{ $user->email }}</x-nb.meta>
                    </flux:table.cell>

                    <flux:table.cell>
                        <x-nb.badge :tone="$roleTone($user->role)">{{ $user->role->label() }}</x-nb.badge>
                    </flux:table.cell>

                    <flux:table.cell>{{ $assignmentLabel($user) }}</flux:table.cell>

                    <flux:table.cell @class(['text-content-tertiary' => $alertEmails($user->role) === 'Tidak ada'])>{{ $alertEmails($user->role) }}</flux:table.cell>

                    <flux:table.cell>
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
                    </flux:table.cell>

                    <flux:table.cell align="end">
                        <flux:button variant="ghost" size="sm" icon="pencil-square" inset="top bottom" wire:click="selectUser({{ $user->id }})" tooltip="Atur" aria-label="Atur {{ $user->name }}" />
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>

        @unless (App\Support\RowsPerPage::showsPager($this->userPage))
            <x-slot:footer>{{ Format::integer($users->count()) }} pengguna</x-slot:footer>
        @endunless
    </flux:table>

    <x-nb.pagination :paginator="$this->userPage" label="Halaman daftar pengguna" noun="pengguna" />

    @php($setsPassword = $newUser['access'] === 'password')

    <x-nb.modal
        name="create-user"
        title="Tambah pengguna"
        :description="$setsPassword ? 'Pengguna masuk dengan kata sandi yang Anda atur. Tidak ada email yang dikirim.' : 'Pengguna menerima email berisi tautan untuk mengatur kata sandinya sendiri.'"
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

            <fieldset class="flex flex-col gap-2">
                <legend class="pb-2 text-label text-content-primary">Akses masuk</legend>
                <x-nb.radio-card name="new-user-access" wire:model.live="newUser.access" value="invite" label="Kirim undangan" description="Pengguna mengatur kata sandinya sendiri lewat email." />
                <x-nb.radio-card name="new-user-access" wire:model.live="newUser.access" value="password" label="Atur kata sandi sekarang" description="Tanpa email. Sampaikan kata sandinya ke pengguna." data-test="new-user-access-password" />
            </fieldset>

            @if ($setsPassword)
                <x-nb.field label="Kata sandi" for="new-user-password" name="newUser.password" required>
                    <x-nb.input id="new-user-password" type="password" wire:model="newUser.password" autocomplete="new-password" viewable />
                </x-nb.field>

                <x-nb.field label="Ulangi kata sandi" for="new-user-password-confirmation" name="newUser.password_confirmation" required>
                    <x-nb.input id="new-user-password-confirmation" type="password" wire:model="newUser.password_confirmation" autocomplete="new-password" viewable />
                </x-nb.field>
            @endif
        </form>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">Batal</x-nb.button>
            </flux:modal.close>
            <x-nb.button type="submit" form="create-user-form" pending="createUser" data-test="confirm-create-user-button">{{ $setsPassword ? 'Buat pengguna' : 'Buat dan kirim undangan' }}</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>

    @php($canChangeRole = $selected !== null && auth()->user()->can('changeRole', $selected))

    <x-nb.modal name="edit-user" title="Atur pengguna">
        @if ($selected)
            <div class="flex items-center gap-3" wire:key="edit-user-{{ $selected->id }}">
                <x-nb.avatar :name="$selected->name" :size="40" />
                <div class="flex min-w-0 flex-col">
                    <span class="truncate text-heading-sm text-content-primary">{{ $selected->name }}</span>
                    <x-nb.meta class="truncate">{{ $selected->email }}</x-nb.meta>
                </div>
                @if ($selected->isDisabled())
                    <x-nb.badge tone="negative" class="ml-auto">Nonaktif</x-nb.badge>
                @endif
            </div>

            @if ($canChangeRole)
                <form id="edit-user-form" wire:submit="saveAssignment" class="flex flex-col gap-4">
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
                </form>
            @else
                <x-nb.alert tone="info">Anda tidak bisa mengubah peran atau mencabut akses akun Anda sendiri.</x-nb.alert>
            @endif

            @if (auth()->user()->can('setPassword', $selected) || auth()->user()->can('resendInvitation', $selected) || auth()->user()->can($selected->isDisabled() ? 'enable' : 'disable', $selected))
                <div class="flex flex-wrap gap-2 border-t border-stroke-primary pt-4">
                    @can('setPassword', $selected)
                        <x-nb.button variant="secondary" size="sm" pending="openSetPasswordModal" wire:click="openSetPasswordModal" data-test="set-password-button">
                            Atur kata sandi
                        </x-nb.button>
                    @endcan

                    @can('resendInvitation', $selected)
                        <x-nb.button variant="secondary" size="sm" wire:click="resendInvitation" pending="resendInvitation">
                            Kirim ulang undangan
                        </x-nb.button>
                    @endcan

                    @if ($selected->isDisabled())
                        @can('enable', $selected)
                            <x-nb.button variant="secondary" size="sm" wire:click="enable" pending="enable">Aktifkan kembali</x-nb.button>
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
        @endif

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">{{ $canChangeRole ? 'Batal' : 'Tutup' }}</x-nb.button>
            </flux:modal.close>
            @if ($canChangeRole)
                <x-nb.button type="submit" form="edit-user-form" pending="saveAssignment" data-test="save-assignment-button">Simpan</x-nb.button>
            @endif
        </x-slot:footer>
    </x-nb.modal>

    @if ($selected)
        <x-nb.modal
            name="set-user-password"
            title="Atur kata sandi {{ $selected->name }}"
            description="Sesi yang sedang aktif dikeluarkan dan tautan undangan yang belum dipakai tidak berlaku lagi. Sampaikan kata sandi baru ke pengguna."
        >
            <form id="set-user-password-form" wire:submit="setPassword" class="flex flex-col gap-4">
                <x-nb.field label="Kata sandi baru" for="set-password" name="passwordForm.password" required>
                    <x-nb.input id="set-password" type="password" wire:model="passwordForm.password" autocomplete="new-password" viewable />
                </x-nb.field>

                <x-nb.field label="Ulangi kata sandi" for="set-password-confirmation" name="passwordForm.password_confirmation" required>
                    <x-nb.input id="set-password-confirmation" type="password" wire:model="passwordForm.password_confirmation" autocomplete="new-password" viewable />
                </x-nb.field>
            </form>

            <x-slot:footer>
                <flux:modal.close>
                    <x-nb.button variant="secondary">Batal</x-nb.button>
                </flux:modal.close>
                <x-nb.button type="submit" form="set-user-password-form" pending="setPassword" data-test="confirm-set-password-button">Simpan kata sandi</x-nb.button>
            </x-slot:footer>
        </x-nb.modal>

        <x-nb.modal
            name="confirm-disable-user"
            title="Cabut akses {{ $selected->name }}?"
            description="Pengguna langsung keluar dan tidak bisa masuk lagi sampai aksesnya diaktifkan kembali. Riwayatnya tetap tersimpan."
        >
            <x-slot:footer>
                <flux:modal.close>
                    <x-nb.button variant="secondary">Batal</x-nb.button>
                </flux:modal.close>
                <x-nb.button variant="danger" wire:click="disable" pending="disable">Cabut akses</x-nb.button>
            </x-slot:footer>
        </x-nb.modal>
    @endif
</div>
