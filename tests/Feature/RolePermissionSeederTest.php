<?php

use App\Console\Commands\GeneratePermissionTypes;
use App\Enums\Permission;
use App\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission as PermissionModel;

/**
 * @return list<string>
 */
function seededPermissionsOf(string $role): array
{
    return Role::findByName($role)->permissions()->orderBy('name')->pluck('name')->all();
}

it('creates every permission and the starting roles', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(PermissionModel::pluck('name')->all())->toEqualCanonicalizing(array_column(Permission::cases(), 'value'))
        ->and(Role::pluck('name')->all())->toEqualCanonicalizing(['admin', 'staff'])
        ->and(seededPermissionsOf('admin'))->toBe(['manage-roles', 'manage-users', 'view-audit-log'])
        ->and(seededPermissionsOf('staff'))->toBe([]);
});

it('keeps the changes made to roles when it runs again', function () {
    $this->seed(RolePermissionSeeder::class);
    Role::findByName('staff')->update(['name' => 'crew']);
    Role::findByName('crew')->givePermissionTo('manage-users');
    Role::create(['name' => 'supervisor'])->givePermissionTo('manage-roles');

    $this->seed(RolePermissionSeeder::class);

    expect(Role::pluck('name')->all())->toEqualCanonicalizing(['admin', 'crew', 'supervisor'])
        ->and(seededPermissionsOf('crew'))->toBe(['manage-users'])
        ->and(seededPermissionsOf('supervisor'))->toBe(['manage-roles']);
});

it('gives the administrator role a permission added by a deploy', function () {
    // An installation from before the permission to manage roles existed.
    PermissionModel::create(['name' => 'manage-users']);
    Role::create(['name' => 'admin'])->givePermissionTo('manage-users');

    $this->seed(RolePermissionSeeder::class);

    expect(seededPermissionsOf('admin'))->toBe(['manage-roles', 'manage-users', 'view-audit-log'])
        ->and(Role::pluck('name')->all())->toBe(['admin']);
});

it('restores essential permissions taken from the administrator role in the database', function () {
    $this->seed(RolePermissionSeeder::class);
    Role::findByName('admin')->permissions()->detach();

    $this->seed(RolePermissionSeeder::class);

    expect(seededPermissionsOf('admin'))->toBe(['manage-roles', 'manage-users']);
});

it('has up to date TypeScript types for the permissions', function () {
    expect(file_get_contents(resource_path('js/types/permissions.ts')))
        ->toBe(GeneratePermissionTypes::contents());
});
