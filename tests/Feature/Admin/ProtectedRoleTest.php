<?php

use App\Exceptions\LastAdministratorException;
use App\Exceptions\ProtectedRoleException;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

dataset('changes that break the administrator role', [
    'rename' => [fn (Role $role) => $role->update(['name' => 'owner'])],
    'delete' => [fn (Role $role) => $role->delete()],
    'revoke managing users' => [fn (Role $role) => $role->revokePermissionTo('manage-users')],
    'revoke managing roles' => [fn (Role $role) => $role->revokePermissionTo('manage-roles')],
    'sync' => [fn (Role $role) => $role->syncPermissions('manage-users')],
]);

dataset('changes that take a permission from a role', [
    'revoke' => [fn (Role $role) => $role->revokePermissionTo('manage-users')],
    'sync' => [fn (Role $role) => $role->syncPermissions([])],
    'delete' => [fn (Role $role) => $role->delete()],
]);

it('refuses to break the administrator role, even while others can manage access', function (Closure $change) {
    User::factory()->create()->givePermissionTo('manage-users', 'manage-roles');
    $role = Role::findByName('admin');

    expect(fn () => $change($role))->toThrow(ProtectedRoleException::class);

    expect(Role::findByName('admin')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['manage-roles', 'manage-users', 'view-audit-log']);
})->with('changes that break the administrator role');

it('refuses to take access from the role of the last administrator', function (Closure $change) {
    $role = Role::create(['name' => 'supervisor'])->givePermissionTo('manage-users');
    $user = User::factory()->create()->assignRole($role);
    // A pending account cannot sign in, so it does not count.
    User::factory()->pending()->create()->assignRole('admin');

    expect(fn () => $change($role))->toThrow(LastAdministratorException::class);

    expect($user->fresh()->can('manage-users'))->toBeTrue();
})->with('changes that take a permission from a role');

it('allows taking access from a role while another administrator remains', function (Closure $change) {
    $role = Role::create(['name' => 'supervisor'])->givePermissionTo('manage-users');
    $user = User::factory()->create()->assignRole($role);
    User::factory()->create()->assignRole('admin');

    $change($role);

    expect($user->fresh()->can('manage-users'))->toBeFalse();
})->with('changes that take a permission from a role');

it('does not trust cached permissions when an account is removed', function () {
    $role = Role::create(['name' => 'supervisor'])->givePermissionTo('manage-users');
    $supervisor = User::factory()->create()->assignRole($role);
    $admin = User::factory()->create()->assignRole('admin');
    app(PermissionRegistrar::class)->getPermissions();

    // As another request would leave things: changed in the database, not in this process's cache.
    DB::table('role_has_permissions')->where('role_id', $role->id)->delete();

    expect(fn () => $admin->delete())->toThrow(LastAdministratorException::class)
        ->and($supervisor->fresh()->can('manage-users'))->toBeFalse();
});
