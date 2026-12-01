<?php

use App\Http\Controllers\Admin\ActivationLinkController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:manage-users'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');

    Route::post('users', [UserController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('users.store');

    Route::post('users/{user}/activation-link', [ActivationLinkController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('users.activation-link.store');
});
