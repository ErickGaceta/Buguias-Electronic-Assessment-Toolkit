<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'module:barco'])
    ->prefix('barco')->name('barco.')->group(function () {
        // BaRCO routes
});

Route::middleware(['auth', 'verified', 'user_type:barangay'])->prefix('barangay')->group(function () {
    // barangay-level assessments (BaRCO, monthly submissions)
});

Route::middleware(['auth', 'verified', 'user_type:municipal'])->prefix('municipal')->group(function () {
    // municipal-level assessments
});

require __DIR__.'/settings.php';
