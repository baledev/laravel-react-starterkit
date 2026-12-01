<?php

use App\Enums\AuditEvent;
use App\Exceptions\LastAdministratorException;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Passkeys\Events\PasskeyRegistered;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Admin', 'email' => 'admin@office.test'])->assignRole('admin');
    // Only the changes made by each test are of interest.
    AuditLog::query()->delete();
});

/**
 * Get the recorded events, oldest first.
 *
 * @return list<AuditEvent>
 */
function recordedEvents(): array
{
    return AuditLog::query()->orderBy('id')->get()->map(fn (AuditLog $log): AuditEvent => $log->event)->all();
}

function recorded(AuditEvent $event): AuditLog
{
    return AuditLog::query()->where('event', $event)->sole();
}

it('records who created an account, its role and its activation link', function () {
    $this->freezeSecond();

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), ['name' => 'Budi', 'email' => 'budi@office.test', 'role' => 'staff']);

    $user = User::where('email', 'budi@office.test')->sole();

    expect(recordedEvents())->toBe([
        AuditEvent::UserCreated,
        AuditEvent::UserRolesChanged,
        AuditEvent::ActivationLinkGenerated,
    ]);

    expect(recorded(AuditEvent::UserCreated))
        ->actor_id->toBe($this->admin->id)
        ->actor_name->toBe('Admin')
        ->actor_email->toBe('admin@office.test')
        ->subject_type->toBe('user')
        ->subject_id->toBe($user->id)
        ->subject_label->toBe('budi@office.test')
        ->ip_address->toBe('127.0.0.1')
        ->created_at->equalTo(now())->toBeTrue()
        ->and(recorded(AuditEvent::UserRolesChanged)->changes)
        ->toEqual(['roles' => ['old' => [], 'new' => ['staff']]]);
});

it('records the old and new values of an edited account', function () {
    $user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@office.test'])->assignRole('staff');
    AuditLog::query()->delete();

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), ['name' => 'Budi S', 'email' => 'budi@office.test', 'role' => 'admin']);

    expect(recordedEvents())->toBe([AuditEvent::UserUpdated, AuditEvent::UserRolesChanged])
        ->and(recorded(AuditEvent::UserUpdated)->changes)->toEqual(['name' => ['old' => 'Budi', 'new' => 'Budi S']])
        ->and(recorded(AuditEvent::UserRolesChanged)->changes)
        ->toEqual(['roles' => ['old' => ['staff'], 'new' => ['admin']]]);
});

it('records nothing when an edit changes nothing', function () {
    $user = User::factory()->create()->assignRole('staff');
    AuditLog::query()->delete();

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), ['name' => $user->name, 'email' => $user->email, 'role' => 'staff'])
        ->assertSessionHasNoErrors();

    expect(AuditLog::count())->toBe(0);
});

it('keeps the history of a deleted account', function () {
    $user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@office.test']);

    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user));

    $this->assertModelMissing($user);

    expect(recordedEvents())->toBe([AuditEvent::UserCreated, AuditEvent::UserDeleted])
        ->and(recorded(AuditEvent::UserDeleted))
        ->subject_label->toBe('budi@office.test')
        ->changes->toEqual([
            'name' => ['old' => 'Budi', 'new' => null],
            'email' => ['old' => 'budi@office.test', 'new' => null],
        ]);
});

it('records a deactivation once', function () {
    $user = User::factory()->create();
    AuditLog::query()->delete();

    $this->actingAs($this->admin)->post(route('admin.users.deactivation.store', $user));
    $this->actingAs($this->admin)->post(route('admin.users.deactivation.store', $user));

    expect(recordedEvents())->toBe([AuditEvent::UserDeactivated]);
});

it('names the owner of an activation link as the one who activated the account', function () {
    $user = User::factory()->pending('secret-token')->create();
    AuditLog::query()->delete();

    $this->post(route('activation.store', 'secret-token'), [
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    expect(recorded(AuditEvent::UserActivated))
        ->actor_id->toBe($user->id)
        ->subject_id->toBe($user->id);
});

it('records a password change without the password', function () {
    $this->actingAs($this->admin)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    expect(recordedEvents())->toBe([AuditEvent::PasswordChanged])
        ->and(recorded(AuditEvent::PasswordChanged)->changes)->toBeNull();
});

it('records a change made from the console without an actor or address', function () {
    $this->artisan('user:create-admin', ['email' => 'second@office.test', '--name' => 'Second'])->assertSuccessful();

    expect(recorded(AuditEvent::UserRolesChanged))
        ->actor_id->toBeNull()
        ->actor_email->toBeNull()
        ->ip_address->toBeNull();
});

it('records the creation, renaming and permissions of a role', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'auditor', 'permissions' => ['view-audit-log']]);

    $role = Role::findByName('auditor');

    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $role), ['name' => 'inspector', 'permissions' => ['manage-users']]);

    expect(recordedEvents())->toBe([
        AuditEvent::RoleCreated,
        AuditEvent::RolePermissionsChanged,
        AuditEvent::RoleUpdated,
        AuditEvent::RolePermissionsChanged,
    ]);

    expect(recorded(AuditEvent::RoleUpdated))
        ->actor_id->toBe($this->admin->id)
        ->subject_type->toBe('role')
        ->subject_id->toBe($role->id)
        ->subject_label->toBe('inspector')
        ->changes->toEqual(['name' => ['old' => 'auditor', 'new' => 'inspector']])
        ->and(AuditLog::query()->latest('id')->first()->changes)
        ->toEqual(['permissions' => ['old' => ['view-audit-log'], 'new' => ['manage-users']]]);
});

it('records changes made through the models', function (Closure $change, AuditEvent $event) {
    $user = User::factory()->create()->assignRole('staff');
    Role::findByName('staff')->givePermissionTo('manage-users');
    $user->givePermissionTo('manage-roles');
    AuditLog::query()->delete();

    $change($user);

    expect(recordedEvents())->toBe([$event]);
})->with([
    'removing a role' => [fn (User $user) => $user->removeRole('staff'), AuditEvent::UserRolesChanged],
    'giving a permission' => [fn (User $user) => $user->givePermissionTo('view-audit-log'), AuditEvent::UserPermissionsChanged],
    'revoking a permission' => [fn (User $user) => $user->revokePermissionTo('manage-roles'), AuditEvent::UserPermissionsChanged],
    'syncing permissions' => [fn (User $user) => $user->syncPermissions([]), AuditEvent::UserPermissionsChanged],
    'revoking from a role' => [fn () => Role::findByName('staff')->revokePermissionTo('manage-users'), AuditEvent::RolePermissionsChanged],
    'deleting a role' => [fn () => Role::findByName('staff')->delete(), AuditEvent::RoleDeleted],
]);

it('records nothing for a change that is refused', function (Closure $change) {
    expect(fn () => $change($this->admin))->toThrow(LastAdministratorException::class);

    expect(AuditLog::count())->toBe(0);
})->with([
    'delete' => [fn (User $admin) => $admin->delete()],
    'deactivate' => [fn (User $admin) => $admin->forceFill(['is_active' => false])->save()],
    'remove role' => [fn (User $admin) => $admin->removeRole('admin')],
]);

it('records two-factor authentication being turned off, but not an abandoned setup', function (bool $confirmed, array $events) {
    $user = User::factory()->withTwoFactor()->create($confirmed ? [] : ['two_factor_confirmed_at' => null]);
    AuditLog::query()->delete();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'));

    expect(recordedEvents())->toBe($events);
})->with([
    'confirmed' => [true, [AuditEvent::TwoFactorDisabled]],
    'never confirmed' => [false, []],
]);

it('records new recovery codes', function () {
    $user = User::factory()->withTwoFactor()->create();
    AuditLog::query()->delete();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.regenerate-recovery-codes'));

    expect(recordedEvents())->toBe([AuditEvent::RecoveryCodesGenerated]);
});

it('records passkeys being added and removed', function () {
    $passkey = $this->admin->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);

    // Registering needs a real authenticator, so only its event is fired.
    PasskeyRegistered::dispatch($this->admin, $passkey);

    $this->actingAs($this->admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $passkey));

    expect(recordedEvents())->toBe([AuditEvent::PasskeyAdded, AuditEvent::PasskeyRemoved])
        ->and(recorded(AuditEvent::PasskeyRemoved)->changes)
        ->toEqual(['passkey' => ['old' => 'Laptop', 'new' => null]]);
});
