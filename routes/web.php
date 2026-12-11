<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Barco\BarcoController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'module:barco'])
    ->prefix('barco')->name('barco.')->group(function () {
        Route::get('/', [BarcoController::class, 'index'])->name('index');
});

Route::middleware(['auth', 'verified', 'user_type:barangay'])->prefix('barangay')->group(function () {
    // barangay-level assessments (BaRCO, monthly submissions)
});

Route::middleware(['auth', 'verified', 'user_type:municipal'])
    ->prefix('barco/validation')->name('barco.validation.')->group(function () {
        Route::get('/', [ValidationController::class, 'index'])->name('index');
        Route::get('{barangay}', [ValidationController::class, 'show'])->name('show');
        Route::post('{barangay}', [ValidationController::class, 'store'])->name('store');
    });

require __DIR__.'/settings.php';
