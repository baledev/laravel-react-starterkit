<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function adminUser(): User
{
    return User::factory()->create(['name' => 'Admin'])->assignRole('admin');
}

dataset('user management requests', [
    'list' => ['get', 'admin.users.index'],
    'create' => ['post', 'admin.users.store'],
    'regenerate' => ['post', 'admin.users.activation-link.store'],
    'update' => ['put', 'admin.users.update'],
    'delete' => ['delete', 'admin.users.destroy'],
    'deactivate' => ['post', 'admin.users.deactivation.store'],
]);

it('redirects guests to the login page', function (string $method, string $route) {
    $target = User::factory()->create();

    $this->{$method}(route($route, ['user' => $target]))->assertRedirect(route('login'));
})->with('user management requests');

it('forbids users without permission to manage users', function (string $method, string $route) {
    $staff = User::factory()->create()->assignRole('staff');
    $target = User::factory()->create();

    $this->actingAs($staff)->{$method}(route($route, ['user' => $target]))->assertForbidden();

    expect($target->refresh()->is_active)->toBeTrue()
        ->and(User::count())->toBe(2);
})->with('user management requests');

it('tells the frontend whether the user can manage users', function (string $role, bool $expected) {
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.manageUsers', $expected)
            ->missing('auth.user.roles'));
})->with([
    'admin' => ['admin', true],
    'staff' => ['staff', false],
]);

it('lists accounts with their activation status', function () {
    $admin = adminUser();
    User::factory()->pending('first')->create(['name' => 'Budi']);
    User::factory()->pending('second')->create(['name' => 'Citra', 'token_expires_at' => now()->subMinute()]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->where('users.data.0.status', 'active')
            ->where('users.data.1.status', 'pending')
            ->where('users.data.2.status', 'expired')
            ->missing('users.data.1.activation_token')
            ->where('roles', ['admin', 'staff']));
});

it('creates a pending account and builds the link from the host the admin is using', function (string $host) {
    $this->freezeSecond();
    config(['invitation.expires_in_hours' => 3]);

    $response = $this->actingAs(adminUser())->from("{$host}/admin/users")->post("{$host}/admin/users", [
        'name' => 'Budi Santoso',
        'email' => 'Budi@Example.com',
        'role' => 'staff',
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect("{$host}/admin/users");

    $user = User::where('email', 'budi@example.com')->sole();
    $url = session('inertia.flash_data.activationLink.url');
    $token = Str::afterLast($url, '/');

    expect($url)->toBe("{$host}/activate/{$token}")
        ->and(strlen($token))->toBe(64)
        ->and($user->activation_token)->toBe(hash('sha256', $token))
        ->and($user->token_expires_at->equalTo(now()->addHours(3)))->toBeTrue()
        ->and($user->is_active)->toBeFalse()
        ->and($user->hasRole('staff'))->toBeTrue();
})->with([
    'local network' => 'http://192.168.1.10:8000',
    'public domain' => 'https://kantor.example.com',
]);

it('rejects invalid account details', function (array $input, string $field) {
    $admin = adminUser();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'role' => 'staff',
            ...$input,
        ])
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(2);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'invalid email' => [['email' => 'budi'], 'email'],
    'taken email in another case' => [['email' => 'Taken@Example.com'], 'email'],
    'missing role' => [['role' => ''], 'role'],
    'unknown role' => [['role' => 'owner'], 'role'],
]);

it('revokes every way into an account when a new link is generated', function () {
    config(['session.driver' => 'database']);
    $admin = adminUser();
    $user = User::factory()->withTwoFactor()->create();
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);
    DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $rememberToken = $user->remember_token;
    $password = $user->password;

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.activation-link.store', $user))
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->activationStatus())->toBe('pending')
        ->and($user->password)->not->toBe($password)
        ->and($user->remember_token)->not->toBe($rememberToken)
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->passkeys()->count())->toBe(0);

    $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
});

it('stops the previous link from working when a new one is generated', function () {
    $user = User::factory()->pending('old-token')->create();

    $this->actingAs(adminUser())->post(route('admin.users.activation-link.store', $user));

    expect(User::query()->activatableWith('old-token')->exists())->toBeFalse();
});

it('forbids admins from resetting their own account', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->post(route('admin.users.activation-link.store', $admin))
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();
});
