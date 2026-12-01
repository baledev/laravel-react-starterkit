<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Create the application's roles and permissions. Safe to run repeatedly.
     */
    public function run(): void
    {
        // The cache is cleared by hand because model events may be disabled while seeding.
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $manageUsers = Permission::findOrCreate('manage-users', 'web');
        $registrar->forgetCachedPermissions();

        Role::findOrCreate('admin', 'web')->givePermissionTo($manageUsers);
        Role::findOrCreate('staff', 'web');

        $registrar->forgetCachedPermissions();
    }
}
