<?php

use App\Models\User;

$question = 'This account is already active. Reset its password and generate a new activation link?';

it('creates a pending administrator and prints a link based on the application URL', function () {
    $this->artisan('user:create-admin', ['email' => 'Admin@Example.com', '--name' => 'Admin'])
        ->expectsOutputToContain(config('app.url').'/activate/')
        ->assertSuccessful();

    $user = User::where('email', 'admin@example.com')->sole();

    expect($user->can('manage-users'))->toBeTrue()
        ->and($user->activationStatus())->toBe('pending');
});

it('fails without creating an account when the email is invalid', function () {
    $this->artisan('user:create-admin', ['email' => 'admin', '--name' => 'Admin'])
        ->assertFailed();

    expect(User::count())->toBe(0);
});

it('promotes an active user without touching the password when the reset is declined', function () use ($question) {
    $user = User::factory()->create();
    $password = $user->password;

    $this->artisan('user:create-admin', ['email' => $user->email])
        ->expectsConfirmation($question, 'no')
        ->assertSuccessful();

    $user->refresh();

    expect($user->hasRole('admin'))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and($user->password)->toBe($password);
});

it('resets an active administrator when the reset is confirmed', function () use ($question) {
    $user = User::factory()->create();

    $this->artisan('user:create-admin', ['email' => $user->email])
        ->expectsConfirmation($question, 'yes')
        ->assertSuccessful();

    expect($user->refresh()->activationStatus())->toBe('pending');
});
