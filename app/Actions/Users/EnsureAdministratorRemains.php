<?php

namespace App\Actions\Users;

use App\Enums\Permission;
use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

class EnsureAdministratorRemains
{
    /**
     * Apply a change to an account or a role, and undo it when it leaves nobody who can administer users.
     *
     * An administrator is any active account with the "manage-users" permission,
     * whether it comes from a role or was given directly.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     *
     * @throws LastAdministratorException
     */
    public function handle(Closure $change): mixed
    {
        try {
            return DB::transaction(function () use ($change): mixed {
                // Locking one shared row makes these changes take turns. Otherwise two
                // administrators could remove each other at the same moment.
                $permission = PermissionModel::query()
                    ->where(['name' => Permission::ManageUsers->value, 'guard_name' => 'web'])
                    ->lockForUpdate()
                    ->first();

                // Without the permission there is no administrator to protect.
                $hadAdministrator = $permission !== null && $this->administratorExists();

                $result = $change();

                if ($hadAdministrator && ! $this->administratorExists()) {
                    throw new LastAdministratorException;
                }

                return $result;
            });
        } finally {
            // The cache may have been filled with a change that was then rolled back.
            $this->forgetCachedPermissions();
        }
    }

    private function administratorExists(): bool
    {
        // Roles may have changed since the permissions were cached, also in another request.
        $this->forgetCachedPermissions();

        return User::query()->where('is_active', true)->permission(Permission::ManageUsers->value)->exists();
    }

    private function forgetCachedPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
