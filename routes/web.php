<?php

use App\Http\Controllers\Barco\BarcoController;
use App\Http\Controllers\Barco\MonthlySubmissionController;
use App\Http\Controllers\Barco\ValidationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'module:barco'])
    ->prefix('barco')->name('barco.')->group(function () {
        Route::get('/', [BarcoController::class, 'index'])->name('index');

        Route::get('submissions', [MonthlySubmissionController::class, 'index'])
            ->name('submissions.index');
        Route::post('submissions/{year}/{month}/evidence', [MonthlySubmissionController::class, 'store'])
            ->whereNumber(['year', 'month'])
            ->name('submissions.store');
        Route::post('submissions/{year}/{month}/submit', [MonthlySubmissionController::class, 'submit'])
            ->whereNumber(['year', 'month'])
            ->name('submissions.submit');
        Route::delete('submissions/evidence/{evidence}', [MonthlySubmissionController::class, 'destroy'])
            ->name('submissions.evidence.destroy');
    });

Route::middleware(['auth', 'verified', 'user_type:municipal'])
    ->prefix('barco/validation')->name('barco.validation.')->group(function () {
        Route::get('/', [ValidationController::class, 'index'])->name('index');
        Route::get('{barangay}', [ValidationController::class, 'show'])->name('show');
        Route::post('{barangay}', [ValidationController::class, 'store'])->name('store');
        Route::post('{barangay}/scores', [ValidationController::class, 'scores'])->name('scores');
        Route::post('{barangay}/participation', [ValidationController::class, 'participation'])->name('participation');
    });

require __DIR__.'/settings.php';