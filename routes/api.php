<?php

use App\Http\Controllers\SimulatedStoreSystemController;
use App\Http\Middleware\EnsureSimulatorIsEnabled;
use Illuminate\Support\Facades\Route;

/*
| The simulated Store System of every Store code (ADR 0003), served only while
| `monitoring.simulator.enabled` is on. Seeded Stores point here.
*/
Route::prefix('sim/stores/{storeCode}')
    ->middleware(EnsureSimulatorIsEnabled::class)
    ->controller(SimulatedStoreSystemController::class)
    ->name('simulator.')
    ->group(function () {
        Route::get('sales', 'sales')->name('sales');
        Route::get('sales/daily', 'dailyTotals')->name('daily-totals');
        Route::get('stock', 'stock')->name('stock');
        Route::get('members', 'members')->name('members');
    });
