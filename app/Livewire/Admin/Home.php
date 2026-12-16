<?php

namespace App\Livewire\Admin;

use App\Enums\MonitoringMode;
use App\Monitoring\Reads\AdminOverview;
use App\Monitoring\Reads\AdminOverviewData;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The Admin home: the connected percentage, Store counts, the Regions whose Alerts reach nobody,
 * and the way into Pengguna, Toko dan wilayah and Kontrol demo.
 */
class Home extends Component
{
    #[Computed]
    public function overview(): AdminOverviewData
    {
        return app(AdminOverview::class)->handle();
    }

    public function render(): View
    {
        return view('livewire.admin.home', [
            'mode' => MonitoringMode::current(),
        ])
            ->title('Beranda admin')
            ->layoutData([
                'breadcrumbs' => [
                    ['label' => 'Back office'],
                    ['label' => 'Beranda'],
                ],
            ]);
    }
}
