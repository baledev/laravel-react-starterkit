<?php

use App\Http\Controllers\Auth\ActivationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['guest', 'throttle:30,1'])->group(function () {
    Route::get('activate/{token}', [ActivationController::class, 'show'])->name('activation.show');
    Route::post('activate/{token}', [ActivationController::class, 'store'])->name('activation.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
