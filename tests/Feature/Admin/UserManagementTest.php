<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Admin'])->assignRole('admin');
});

it('updates the name, email address and role of an account', function () {
    $user = User::factory()->create()->assignRole('staff');

    $this->actingAs($this->admin)
        ->from(route('admin.users.index', ['search' => 'budi']))
        ->put(route('admin.users.update', $user), [
            'name' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
            'role' => 'admin',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index', ['search' => 'budi']))
        ->assertInertiaFlash('toast.type', 'success');

    $user->refresh();

    expect($user->only(['name', 'email']))->toBe(['name' => 'Budi Santoso', 'email' => 'budi@example.com'])
        ->and($user->getRoleNames()->all())->toBe(['admin'])
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->is_active)->toBeTrue();
});

it('keeps the verification when the email address is unchanged', function () {
    $user = User::factory()->create(['email' => 'budi@example.com'])->assignRole('staff');

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), ['name' => 'Budi', 'email' => 'budi@example.com', 'role' => 'staff'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Budi')
        ->and($user->email_verified_at)->not->toBeNull();
});

it('rejects invalid changes', function (array $input, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com'])->assignRole('staff');

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Citra',
            'email' => 'citra@example.com',
            'role' => 'admin',
            ...$input,
        ])
        ->assertSessionHasErrors($field);

    expect($user->refresh()->name)->toBe('Budi')
        ->and($user->getRoleNames()->all())->toBe(['staff']);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'invalid email' => [['email' => 'citra'], 'email'],
    'taken email in another case' => [['email' => 'Taken@Example.com'], 'email'],
    'missing role' => [['role' => ''], 'role'],
    'unknown role' => [['role' => 'owner'], 'role'],
]);

it('revokes every way into an account when it is deactivated', function (string $state) {
    $this->freezeSecond();
    config(['session.driver' => 'database']);
    $user = User::factory()->withTwoFactor()->{$state}()->create();
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);
    DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $rememberToken = $user->remember_token;
    $password = $user->password;

    $this->actingAs($this->admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.deactivation.store', $user))
        ->assertRedirect(route('admin.users.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $user->refresh();

    expect($user->activationStatus())->toBe('deactivated')
        ->and($user->deactivated_at->equalTo(now()))->toBeTrue()
        ->and($user->activation_token)->toBeNull()
        ->and($user->token_expires_at)->toBeNull()
        ->and($user->password)->not->toBe($password)
        ->and($user->remember_token)->not->toBe($rememberToken)
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->passkeys()->count())->toBe(0);

    $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
})->with([
    'active account' => 'unverified',
    'pending account' => 'pending',
]);

it('stops a deactivated user from signing in or continuing a session', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.users.deactivation.store', $user));
    auth()->logout();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->assertGuest();

    $this->actingAs($user->refresh())->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps the original date when an account is deactivated again', function () {
    $this->freezeSecond();
    $user = User::factory()->deactivated()->create(['deactivated_at' => now()->subWeek()]);

    $this->actingAs($this->admin)->post(route('admin.users.deactivation.store', $user));

    expect($user->refresh()->deactivated_at->equalTo(now()->subWeek()))->toBeTrue();
});

it('reactivates a deactivated account with a new activation link', function () {
    $user = User::factory()->deactivated()->create();

    $this->actingAs($this->admin)->post(route('admin.users.activation-link.store', $user));

    $user->refresh();

    expect($user->activationStatus())->toBe('pending')
        ->and($user->deactivated_at)->toBeNull();
});

it('lists and filters deactivated accounts apart from pending and expired ones', function (string $status, string $name) {
    User::factory()->deactivated()->create(['name' => 'Budi']);
    User::factory()->pending('first')->create(['name' => 'Citra']);
    User::factory()->pending('second')->create(['name' => 'Dewi', 'token_expires_at' => now()->subMinute()]);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['filters' => ['status' => [$status]]]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', $name)
            ->where('users.data.0.status', $status));
})->with([
    'deactivated' => ['deactivated', 'Budi'],
    'pending' => ['pending', 'Citra'],
    'expired' => ['expired', 'Dewi'],
]);

it('permanently deletes an account and frees its email address', function () {
    $user = User::factory()->create()->assignRole('staff');
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);

    $this->actingAs($this->admin)
        ->from(route('admin.users.index'))
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.users.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $this->assertModelMissing($user);
    $this->assertDatabaseMissing('passkeys', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);

    $this->post(route('admin.users.store'), ['name' => 'Budi', 'email' => $user->email, 'role' => 'staff'])
        ->assertSessionHasNoErrors();
});

it('forbids admins from changing their own account here', function (string $method, string $route) {
    // Another administrator, so the refusal does not come from the last administrator check.
    User::factory()->create()->assignRole('admin');

    $this->actingAs($this->admin)
        ->{$method}(route($route, $this->admin), ['name' => 'Budi', 'email' => 'budi@example.com', 'role' => 'staff'])
        ->assertForbidden();

    $stored = $this->admin->fresh();

    expect($stored)->not->toBeNull()
        ->and($stored->name)->toBe('Admin')
        ->and($stored->is_active)->toBeTrue()
        ->and($stored->getRoleNames()->all())->toBe(['admin']);
})->with([
    'update' => ['put', 'admin.users.update'],
    'delete' => ['delete', 'admin.users.destroy'],
    'deactivate' => ['post', 'admin.users.deactivation.store'],
]);
