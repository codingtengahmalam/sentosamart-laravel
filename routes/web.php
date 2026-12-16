<?php

use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::get('ekspor/{table}', ExportController::class)
        ->middleware('can:export')
        ->name('exports.download');
});

require __DIR__.'/settings.php';

if (app()->environment('local')) {
    require __DIR__.'/design-system.php';
}
