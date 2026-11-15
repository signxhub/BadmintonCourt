<?php

use App\Http\Controllers\LicenseCheckController;
use Illuminate\Support\Facades\Route;

// Rented copies ask the licence server (this install) whether they may run.
Route::get('/license/check', LicenseCheckController::class)->middleware('throttle:60,1')->name('license.check');
