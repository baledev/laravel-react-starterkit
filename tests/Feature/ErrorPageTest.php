<?php

use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.debug' => false]);

    Route::middleware('web')->group(function () {
        Route::get('_test/server-error', fn () => throw new RuntimeException('Secret failure detail'));
        // CSRF verification is skipped in tests, so the route fails the way the middleware would.
        Route::put('_test/expired', fn () => throw new TokenMismatchException);
    });
});

it('shows the error page to a user without permission', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 403));
});

it('shows the error page for an unknown address, also in debug mode', function (bool $debug) {
    config(['app.debug' => $debug]);

    $this->get('/missing')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
})->with(['debug off' => false, 'debug on' => true]);

it('answers an Inertia visit with the error page', function () {
    $this->get('/missing', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
        ->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJson(['component' => 'error', 'props' => ['status' => 404]]);
});

it('shows the error page for a server error without revealing its cause', function () {
    $this->get('_test/server-error')
        ->assertInternalServerError()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500))
        ->assertDontSee('Secret failure detail');
});

it('keeps the detailed exception page for a server error in debug mode', function () {
    config(['app.debug' => true]);

    $this->get('_test/server-error')
        ->assertInternalServerError()
        ->assertSee('Secret failure detail');
});

it('shows the error page during maintenance', function () {
    $this->mock(MaintenanceMode::class, function ($mock) {
        $mock->shouldReceive('active')->andReturn(true);
        $mock->shouldReceive('data')->andReturn([]);
    });

    $this->get(route('login'))
        ->assertServiceUnavailable()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 503));
});

it('leaves errors of JSON requests as JSON', function () {
    $this->getJson('/missing')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('sends the user back with a message when the page has expired', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('profile.edit'))
        ->put('_test/expired')
        ->assertStatus(303)
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'warning', 'message' => 'The page expired. Please try again.']);
});

it('keeps the expired page message when the session has ended too', function () {
    $this->from(route('dashboard'))->put('_test/expired')->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toast.message', 'The page expired. Please try again.'));
});
