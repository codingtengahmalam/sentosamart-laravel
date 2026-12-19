<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\ShowsActionErrors;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use App\Services\Actions\ChangeUserRole;
use App\Services\Actions\CreateUser;
use App\Services\Actions\DisableUser;
use App\Services\Actions\EnableUser;
use App\Services\Actions\ResendInvitation;
use App\Services\Actions\SetUserPassword;
use App\Services\Reads\UserList;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pengguna (Nabita screen 08, under Master data): the Admin creates users with a Role and its
 * assignment, changes them, disables and enables them, resends invites and sets passwords. Every
 * change goes through an Action, which authorizes and validates it.
 */
class Users extends Component
{
    use PaginatesRows, ShowsActionErrors;

    /**
     * The create form, in the "Tambah pengguna" modal. `access` is how the user gets in: an
     * invite email ('invite') or a password the Admin sets now ('password').
     *
     * @var array{name: string, email: string, role: string, assigned_region_id: int|string|null, assigned_store_id: int|string|null, access: string, password: string, password_confirmation: string}
     */
    public array $newUser = [
        'name' => '',
        'email' => '',
        'role' => 'bi_analyst',
        'assigned_region_id' => null,
        'assigned_store_id' => null,
        'access' => 'invite',
        'password' => '',
        'password_confirmation' => '',
    ];

    /**
     * The new password for the selected user, in the "Atur kata sandi" modal. Cleared once saved,
     * so it does not stay in the component's state.
     *
     * @var array{password: string, password_confirmation: string}
     */
    public array $passwordForm = [
        'password' => '',
        'password_confirmation' => '',
    ];

    #[Locked]
    public ?int $selectedUserId = null;

    /**
     * The selected user's Role and assignment, in the "Atur pengguna" modal.
     *
     * @var array{role: string, assigned_region_id: int|string|null, assigned_store_id: int|string|null}
     */
    public array $assignment = [
        'role' => 'bi_analyst',
        'assigned_region_id' => null,
        'assigned_store_id' => null,
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return app(UserList::class)->handle();
    }

    /**
     * The page of the users table.
     *
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function userPage(): LengthAwarePaginator
    {
        return $this->paginateRows($this->users, 'usersPage');
    }

    #[Computed]
    public function selectedUser(): ?User
    {
        return $this->selectedUserId === null ? null : $this->users->firstWhere('id', $this->selectedUserId);
    }

    /**
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return Region::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Stores a Store Manager can be assigned to: every Store that is not Deactivated.
     *
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return Store::query()->active()->orderBy('code')->get(['id', 'code', 'name']);
    }

    public function openCreateModal(): void
    {
        $this->reset('newUser');
        $this->resetErrorBag();

        Flux::modal('create-user')->show();
    }

    public function createUser(CreateUser $createUser): void
    {
        $role = Role::tryFrom($this->newUser['role']);
        $setsPassword = $this->newUser['access'] === 'password';

        $user = $this->withErrorsOn('newUser', fn (): User => $createUser->handle(
            Auth::user(),
            $this->newUser['name'],
            $this->newUser['email'],
            $this->newUser['role'],
            $role === Role::RegionalManager ? $this->toId($this->newUser['assigned_region_id']) : null,
            $role === Role::StoreManager ? $this->toId($this->newUser['assigned_store_id']) : null,
            $setsPassword ? $this->newUser['password'] : null,
            $setsPassword ? $this->newUser['password_confirmation'] : null,
        ));

        Flux::modal('create-user')->close();
        $this->reset('newUser');
        unset($this->users, $this->userPage);

        Flux::toast(variant: 'success', text: $setsPassword
            ? "{$user->name} dibuat. Sampaikan kata sandinya ke {$user->email}."
            : "{$user->name} dibuat. Undangan dikirim ke {$user->email}.");
    }

    public function selectUser(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        $this->selectedUserId = $user->id;
        $this->assignment = [
            'role' => $user->role->value,
            'assigned_region_id' => $user->assigned_region_id,
            'assigned_store_id' => $user->assigned_store_id,
        ];
        $this->resetErrorBag();
        unset($this->selectedUser);

        Flux::modal('edit-user')->show();
    }

    public function saveAssignment(ChangeUserRole $changeUserRole): void
    {
        $user = $this->selectedUserOrFail();
        $role = Role::tryFrom($this->assignment['role']);

        $this->withErrorsOn('assignment', fn (): User => $changeUserRole->handle(
            Auth::user(),
            $user,
            $this->assignment['role'],
            $role === Role::RegionalManager ? $this->toId($this->assignment['assigned_region_id']) : null,
            $role === Role::StoreManager ? $this->toId($this->assignment['assigned_store_id']) : null,
        ));

        Flux::modal('edit-user')->close();
        $this->refreshLists();
        Flux::toast(variant: 'success', text: "Peran {$user->name} tersimpan.");
    }

    public function disable(DisableUser $disableUser): void
    {
        $user = $this->selectedUserOrFail();

        $disableUser->handle(Auth::user(), $user, CarbonImmutable::now());

        Flux::modal('confirm-disable-user')->close();
        $this->refreshLists();
        Flux::toast(variant: 'success', text: "Akses {$user->name} dicabut.");
    }

    public function enable(EnableUser $enableUser): void
    {
        $user = $this->selectedUserOrFail();

        $enableUser->handle(Auth::user(), $user);

        $this->refreshLists();
        Flux::toast(variant: 'success', text: "Akses {$user->name} aktif kembali.");
    }

    public function resendInvitation(ResendInvitation $resendInvitation): void
    {
        $user = $this->selectedUserOrFail();

        $resendInvitation->handle(Auth::user(), $user);

        Flux::toast(variant: 'success', text: "Undangan baru dikirim ke {$user->email}.");
    }

    public function openSetPasswordModal(): void
    {
        $this->authorize('setPassword', $this->selectedUserOrFail());

        $this->reset('passwordForm');
        $this->resetErrorBag();

        Flux::modal('set-user-password')->show();
    }

    public function setPassword(SetUserPassword $setUserPassword): void
    {
        $user = $this->selectedUserOrFail();

        $this->withErrorsOn('passwordForm', fn (): User => $setUserPassword->handle(
            Auth::user(),
            $user,
            $this->passwordForm['password'],
            $this->passwordForm['password_confirmation'],
        ));

        $this->reset('passwordForm');
        Flux::modal('set-user-password')->close();
        Flux::toast(variant: 'success', text: "Kata sandi {$user->name} diperbarui. Sesi yang sedang aktif dikeluarkan.");
    }

    public function render(): View
    {
        return view('livewire.admin.users')
            ->title('Pengguna')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Back office', 'href' => route('admin.home')],
                    ['label' => 'Pengguna'],
                ],
            ]);
    }

    private function selectedUserOrFail(): User
    {
        return User::query()->findOrFail($this->selectedUserId);
    }

    private function refreshLists(): void
    {
        unset($this->users, $this->userPage, $this->selectedUser);
    }

    private function toId(int|string|null $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
