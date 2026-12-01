<?php

namespace App\Actions\Users;

use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class EnsureAdministratorRemains
{
    /**
     * Apply a change to an account, and undo it when it leaves nobody who can administer users.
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
        return DB::transaction(function () use ($change): mixed {
            // Locking one shared row makes these changes take turns. Otherwise two
            // administrators could remove each other at the same moment.
            $permission = Permission::query()
                ->where(['name' => 'manage-users', 'guard_name' => 'web'])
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
    }

    private function administratorExists(): bool
    {
        return User::query()->where('is_active', true)->permission('manage-users')->exists();
    }
}
