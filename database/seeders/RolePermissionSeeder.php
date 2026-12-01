<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Create the application's permissions and starting roles.
     *
     * Runs on every deploy, so it only adds what is missing and leaves the roles
     * as they were arranged in the interface. The administrator role receives
     * each new permission once, and always has the essential ones. The other
     * starting roles are created only together with the administrator role, so
     * renaming one does not bring it back.
     */
    public function run(): void
    {
        // The cache is cleared by hand because model events may be disabled while seeding.
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $newPermissions = [];

        foreach (Permission::cases() as $permission) {
            if (PermissionModel::findOrCreate($permission->value, 'web')->wasRecentlyCreated) {
                $newPermissions[] = $permission->value;
            }

            $registrar->forgetCachedPermissions();
        }

        $administrator = Role::findOrCreate(Role::ADMINISTRATOR, 'web');
        $administrator->givePermissionTo(array_values(array_unique([
            ...array_column(Permission::essential(), 'value'),
            ...$newPermissions,
        ])));

        if ($administrator->wasRecentlyCreated) {
            $administrator->givePermissionTo(array_column(Permission::cases(), 'value'));
            Role::findOrCreate('staff', 'web');
        }

        $registrar->forgetCachedPermissions();
    }
}
