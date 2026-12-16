<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\ReportDownloadController;
use App\Livewire\Admin\Control;
use App\Livewire\Admin\Home as AdminHome;
use App\Livewire\Admin\Locations as AdminLocations;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Monitoring\Alerts;
use App\Livewire\Monitoring\DataStatus;
use App\Livewire\Monitoring\Members;
use App\Livewire\Monitoring\ReportDeliveries;
use App\Livewire\Monitoring\Reports;
use App\Livewire\Monitoring\Sales;
use App\Livewire\Monitoring\ScheduledReports;
use App\Livewire\Monitoring\Stock;
use App\Livewire\Monitoring\Summary;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Summary::class)
        ->middleware('can:view-monitoring')
        ->name('dashboard');
    Route::livewire('penjualan', Sales::class)
        ->middleware('can:view-monitoring')
        ->name('sales.index');
    Route::livewire('stok', Stock::class)
        ->middleware('can:view-monitoring')
        ->name('stock.index');
    Route::livewire('member', Members::class)
        ->middleware('can:view-monitoring')
        ->name('members.index');
    Route::livewire('alert', Alerts::class)
        ->middleware('can:view-monitoring')
        ->name('alerts.index');
    Route::livewire('status-data', DataStatus::class)
        ->middleware('can:view-monitoring')
        ->name('data-status.index');

    Route::livewire('laporan', Reports::class)
        ->middleware('can:download-reports')
        ->name('reports.index');
    Route::get('laporan/unduh', ReportDownloadController::class)
        ->middleware('can:download-reports')
        ->name('reports.download');
    Route::livewire('laporan/jadwal', ScheduledReports::class)
        ->middleware('can:manage-scheduled-reports')
        ->name('scheduled-reports.index');
    Route::livewire('laporan/riwayat', ReportDeliveries::class)
        ->middleware('can:view-report-deliveries')
        ->name('report-deliveries.index');

    Route::get('ekspor/{table}', ExportController::class)
        ->middleware('can:export')
        ->name('exports.download');

    Route::livewire('admin', AdminHome::class)
        ->middleware('can:view-admin-home')
        ->name('admin.home');
    Route::livewire('admin/pengguna', AdminUsers::class)
        ->middleware('can:manage-users')
        ->name('admin.users');
    Route::livewire('admin/toko-dan-wilayah', AdminLocations::class)
        ->middleware('can:manage-locations')
        ->name('admin.locations');
    Route::livewire('kontrol', Control::class)
        ->middleware('can:use-control-page')
        ->name('control.index');
});

require __DIR__.'/settings.php';

if (app()->environment('local')) {
    require __DIR__.'/design-system.php';
}
