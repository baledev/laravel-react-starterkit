<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\BrandingLogoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

// Served by a route so the installed app carries APP_NAME. Browsers request it without cookies.
Route::get('site.webmanifest', fn () => response()->json([
    'name' => config('app.name'),
    'short_name' => config('app.name'),
    'icons' => array_map(fn (int $size): array => [
        'src' => "/web-app-manifest-{$size}x{$size}.png",
        'sizes' => "{$size}x{$size}",
        'type' => 'image/png',
        'purpose' => 'maskable',
    ], [192, 512]),
    'theme_color' => '#ffffff',
    'background_color' => '#ffffff',
    'display' => 'standalone',
], headers: ['Content-Type' => 'application/manifest+json']))
    ->withoutMiddleware('web')
    ->name('manifest');

Route::get('branding/logo', BrandingLogoController::class)->name('branding.logo');

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('notifications/{notification}', [NotificationController::class, 'update'])->name('notifications.update');

    Route::get('users/{user}/avatar', AvatarController::class)->name('users.avatar');

    Route::post('attachments', [AttachmentController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
});

Route::middleware(['guest', 'throttle:30,1'])->group(function () {
    Route::get('activate/{token}', [ActivationController::class, 'show'])->name('activation.show');
    Route::post('activate/{token}', [ActivationController::class, 'store'])->name('activation.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
