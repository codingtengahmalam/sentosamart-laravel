<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\ShowsActionErrors;
use App\Models\Region;
use App\Models\Store;
use App\Services\Actions\AddStore;
use App\Services\Actions\ChangeStoreRegion;
use App\Services\Actions\CreateRegion;
use App\Services\Actions\DeactivateStore;
use App\Services\Actions\RenameRegion;
use App\Services\Actions\UpdateStore;
use App\Services\Reads\RegionList;
use App\Services\Reads\StoreList;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Toko dan wilayah: the Admin creates and renames Regions, and adds, edits and deactivates
 * Stores (ADR 0002). The access token is write-only: the form never holds a saved token. A
 * Store's Region can change only while it is a Not Connected Store.
 */
class Locations extends Component
{
    use PaginatesRows, ShowsActionErrors;

    #[Url(except: 'stores')]
    public string $tab = 'stores';

    #[Locked]
    public ?int $editingRegionId = null;

    /**
     * @var array{name: string}
     */
    public array $regionForm = ['name' => ''];

    #[Locked]
    public ?int $editingStoreId = null;

    /**
     * The add/edit Store form. `access_token` is always blank when the form opens.
     *
     * @var array{code: string, name: string, address: string, store_system_url: string, access_token: string, region_id: int|string|null}
     */
    public array $storeForm = [
        'code' => '',
        'name' => '',
        'address' => '',
        'store_system_url' => '',
        'access_token' => '',
        'region_id' => null,
    ];

    #[Locked]
    public ?int $deactivatingStoreId = null;

    public function mount(): void
    {
        $this->authorize('manage-locations');

        if (! in_array($this->tab, ['stores', 'regions'], true)) {
            $this->tab = 'stores';
        }
    }

    /**
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return app(RegionList::class)->handle();
    }

    /**
     * @return Collection<int, Store>
     */
    #[Computed]
    public function stores(): Collection
    {
        return app(StoreList::class)->handle();
    }

    /**
     * The page of the Regions tab's table.
     *
     * @return LengthAwarePaginator<int, Region>
     */
    #[Computed]
    public function regionPage(): LengthAwarePaginator
    {
        return $this->paginateRows($this->regions, 'regionsPage');
    }

    /**
     * The page of the Stores tab's table.
     *
     * @return LengthAwarePaginator<int, Store>
     */
    #[Computed]
    public function storePage(): LengthAwarePaginator
    {
        return $this->paginateRows($this->stores, 'storesPage');
    }

    #[Computed]
    public function editingStore(): ?Store
    {
        return $this->editingStoreId === null ? null : $this->stores->firstWhere('id', $this->editingStoreId);
    }

    #[Computed]
    public function deactivatingStore(): ?Store
    {
        return $this->deactivatingStoreId === null ? null : $this->stores->firstWhere('id', $this->deactivatingStoreId);
    }

    public function openRegionForm(?int $regionId = null): void
    {
        $region = $regionId === null ? null : Region::query()->findOrFail($regionId);

        $this->editingRegionId = $region?->id;
        $this->regionForm = ['name' => $region->name ?? ''];
        $this->resetErrorBag();

        Flux::modal('region-form')->show();
    }

    public function saveRegion(CreateRegion $createRegion, RenameRegion $renameRegion): void
    {
        $region = $this->withErrorsOn('regionForm', fn (): Region => $this->editingRegionId === null
            ? $createRegion->handle(Auth::user(), $this->regionForm['name'])
            : $renameRegion->handle(Auth::user(), Region::query()->findOrFail($this->editingRegionId), $this->regionForm['name']));

        $created = $this->editingRegionId === null;

        Flux::modal('region-form')->close();
        $this->reset('editingRegionId', 'regionForm');
        unset($this->regions, $this->stores, $this->regionPage, $this->storePage);

        Flux::toast(variant: 'success', text: $created ? "Wilayah {$region->name} dibuat." : "Wilayah diganti menjadi {$region->name}.");
    }

    public function openStoreForm(?int $storeId = null): void
    {
        $store = $storeId === null ? null : Store::query()->findOrFail($storeId);

        $this->editingStoreId = $store?->id;
        $this->storeForm = [
            'code' => $store->code ?? '',
            'name' => $store->name ?? '',
            'address' => $store->address ?? '',
            'store_system_url' => $store->store_system_url ?? '',
            'access_token' => '',
            'region_id' => $store->region_id ?? null,
        ];
        $this->resetErrorBag();
        unset($this->editingStore);

        Flux::modal('store-form')->show();
    }

    public function saveStore(AddStore $addStore, UpdateStore $updateStore, ChangeStoreRegion $changeStoreRegion): void
    {
        $admin = Auth::user();
        $regionId = $this->toId($this->storeForm['region_id']);

        if ($this->editingStoreId === null) {
            $store = $this->withErrorsOn('storeForm', fn (): Store => $addStore->handle(
                $admin,
                $this->storeForm['name'],
                $this->storeForm['address'],
                $this->storeForm['code'],
                $this->storeForm['store_system_url'],
                $this->storeForm['access_token'],
                $regionId,
            ));
            $message = "{$store->name} ditambahkan. Toko ini belum terhubung sampai tarikan pertama berhasil.";
        } else {
            $store = Store::query()->findOrFail($this->editingStoreId);

            $this->withErrorsOn('storeForm', fn () => DB::transaction(function () use ($admin, $store, $regionId, $updateStore, $changeStoreRegion): void {
                $updateStore->handle(
                    $admin,
                    $store,
                    $this->storeForm['name'],
                    $this->storeForm['address'],
                    $this->storeForm['store_system_url'],
                    $this->storeForm['access_token'],
                );

                if ($regionId !== null && $regionId !== $store->region_id) {
                    $changeStoreRegion->handle($admin, $store, $regionId);
                }
            }));
            $message = "{$store->name} tersimpan.";
        }

        Flux::modal('store-form')->close();
        $this->reset('editingStoreId', 'storeForm');
        unset($this->stores, $this->regions, $this->regionPage, $this->storePage, $this->editingStore);

        Flux::toast(variant: 'success', text: $message);
    }

    public function confirmDeactivation(int $storeId): void
    {
        $this->deactivatingStoreId = Store::query()->findOrFail($storeId)->id;
        unset($this->deactivatingStore);

        Flux::modal('confirm-deactivate-store')->show();
    }

    public function deactivateStore(DeactivateStore $deactivateStore): void
    {
        $store = $deactivateStore->handle(Auth::user(), Store::query()->findOrFail($this->deactivatingStoreId), CarbonImmutable::now());

        Flux::modal('confirm-deactivate-store')->close();
        $this->reset('deactivatingStoreId');
        unset($this->stores, $this->storePage, $this->deactivatingStore);

        Flux::toast(variant: 'success', text: "{$store->name} dinonaktifkan.");
    }

    public function render(): View
    {
        return view('livewire.admin.locations')
            ->title('Toko dan wilayah')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Back office', 'href' => route('admin.home')],
                    ['label' => 'Toko dan wilayah'],
                ],
            ]);
    }

    private function toId(int|string|null $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
