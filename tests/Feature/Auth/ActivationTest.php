<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

$newPassword = [
    'password' => 'new-secret-password',
    'password_confirmation' => 'new-secret-password',
];

dataset('unusable links', [
    'unknown token' => fn () => 'unknown-token',
    'expired token' => function () {
        User::factory()->pending('expired-token')->create(['token_expires_at' => now()->subSecond()]);

        return 'expired-token';
    },
]);

it('shows the account that a valid link belongs to', function () {
    $user = User::factory()->pending('valid-token')->create();

    $this->get(route('activation.show', 'valid-token'))
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/activate-account')
            ->where('account', ['name' => $user->name, 'email' => $user->email]));
});

it('shows no account for a link that cannot be used', function (string $token) {
    $this->get(route('activation.show', $token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('account', null));
})->with('unusable links');

it('activates the account and lets the user log in with the chosen password', function () use ($newPassword) {
    $user = User::factory()->pending('valid-token')->create();

    $this->post(route('activation.store', 'valid-token'), $newPassword)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $user->refresh();

    expect($user->is_active)->toBeTrue()
        ->and($user->activation_token)->toBeNull()
        ->and($user->token_expires_at)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'new-secret-password']);

    $this->assertAuthenticatedAs($user);
});

it('accepts a link only once', function () use ($newPassword) {
    $user = User::factory()->pending('valid-token')->create();
    $this->post(route('activation.store', 'valid-token'), $newPassword);
    $password = $user->refresh()->password;

    $this->post(route('activation.store', 'valid-token'), [
        'password' => 'another-password',
        'password_confirmation' => 'another-password',
    ])->assertSessionHasErrors('token');

    expect($user->refresh()->password)->toBe($password);
});

it('rejects activation with a link that cannot be used', function (string $token) use ($newPassword) {
    $this->post(route('activation.store', $token), $newPassword)
        ->assertSessionHasErrors('token');

    expect(User::where('is_active', true)->exists())->toBeFalse();
})->with('unusable links');

it('keeps the link usable when the password is rejected', function () {
    $user = User::factory()->pending('valid-token')->create();

    $this->post(route('activation.store', 'valid-token'), [
        'password' => 'new-secret-password',
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');

    expect($user->refresh()->activationStatus())->toBe('pending');
});

it('refuses password login for an account that is not active', function () {
    $user = User::factory()->pending()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('signs out a session that belongs to an account that is not active', function () {
    $user = User::factory()->pending()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
