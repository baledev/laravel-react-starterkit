<?php

use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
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

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['guest', 'throttle:30,1'])->group(function () {
    Route::get('activate/{token}', [ActivationController::class, 'show'])->name('activation.show');
    Route::post('activate/{token}', [ActivationController::class, 'store'])->name('activation.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
