<?php

use Illuminate\Support\Facades\Route;

/*
 * Nabita Design System showcase. Registered only in the local environment (see routes/web.php).
 */
Route::view('design-system', 'design-system.index')->name('design-system');
