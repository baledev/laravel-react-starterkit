<?php

use App\Http\Controllers\Admin\ActivationLinkController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DeactivationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SignInController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('can:manage-users')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');

        Route::get('users/export', [UserController::class, 'export'])
            ->middleware('throttle:10,1')
            ->name('users.export');

        Route::get('users/import/template', [UserImportController::class, 'template'])->name('users.import.template');

        Route::post('users/import', [UserImportController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('users.import.store');

        Route::post('users', [UserController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('users.store');

        Route::post('users/{user}/activation-link', [ActivationLinkController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('users.activation-link.store');

        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('throttle:30,1')
            ->name('users.update');

        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('throttle:30,1')
            ->name('users.destroy');

        Route::post('users/{user}/deactivation', [DeactivationController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('users.deactivation.store');
    });

    Route::middleware('can:manage-roles')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');

        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('roles.store');

        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');

        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('throttle:30,1')
            ->name('roles.update');
    });

    Route::middleware('can:view-audit-log')->group(function () {
        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('sign-ins', [SignInController::class, 'index'])->name('sign-ins.index');
    });
});
