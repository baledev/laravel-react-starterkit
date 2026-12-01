<?php

namespace App\Models;

use App\Actions\Users\EnsureAdministratorRemains;
use App\Concerns\RecordsAccessChanges;
use App\Enums\Permission;
use App\Exceptions\LastAdministratorException;
use App\Exceptions\ProtectedRoleException;
use App\Observers\RoleObserver;
use Closure;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

/**
 * A role that refuses changes which would lock people out of managing access.
 *
 * The administrator role cannot be renamed, deleted or lose an essential
 * permission (ProtectedRoleException), and no role can be changed so that no
 * active account can manage users (LastAdministratorException).
 *
 * Only changes made through this model are checked. Queries that write to the
 * database directly, such as permissions()->detach(), are not. Changes made
 * through this model are also recorded in the audit log.
 */
#[ObservedBy(RoleObserver::class)]
class Role extends SpatieRole
{
    use RecordsAccessChanges;

    /**
     * The role of the administrators, created by RolePermissionSeeder.
     */
    public const ADMINISTRATOR = 'admin';

    private bool $isCheckingAccess = false;

    /**
     * Determine whether this is the administrator role, going by its stored name.
     */
    public function isAdministrator(): bool
    {
        return $this->getOriginal('name', $this->getAttribute('name')) === self::ADMINISTRATOR;
    }

    /**
     * @param  array<string, mixed>  $options
     *
     * @throws ProtectedRoleException
     */
    public function save(array $options = []): bool
    {
        if ($this->exists && $this->isDirty('name') && $this->isAdministrator()) {
            throw ProtectedRoleException::cannotBeRenamedOrDeleted();
        }

        return parent::save($options);
    }

    /**
     * @throws ProtectedRoleException
     * @throws LastAdministratorException
     */
    public function delete(): ?bool
    {
        if ($this->isAdministrator()) {
            throw ProtectedRoleException::cannotBeRenamedOrDeleted();
        }

        return $this->keepingAccess(fn (): ?bool => parent::delete());
    }

    /**
     * @param  mixed  ...$permissions
     */
    public function givePermissionTo(...$permissions): static
    {
        $this->recordingAccessChanges(fn (): static => parent::givePermissionTo(...$permissions));

        // Another request may cache the old permissions before the transaction commits.
        DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());

        return $this;
    }

    /**
     * @param  mixed  $permission
     *
     * @throws ProtectedRoleException
     * @throws LastAdministratorException
     */
    public function revokePermissionTo($permission): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAccess(
            fn (): static => parent::revokePermissionTo($permission),
        ));
    }

    /**
     * @param  mixed  ...$permissions
     *
     * @throws ProtectedRoleException
     * @throws LastAdministratorException
     */
    public function syncPermissions(...$permissions): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAccess(
            fn (): static => parent::syncPermissions(...$permissions),
        ));
    }

    /**
     * Apply a change to the role, and undo it when it takes away access that must remain.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    private function keepingAccess(Closure $change): mixed
    {
        // A sync may revoke before it grants, so only the outermost change is checked.
        if ($this->isCheckingAccess) {
            return $change();
        }

        $this->isCheckingAccess = true;

        try {
            $result = app(EnsureAdministratorRemains::class)->handle(function () use ($change): mixed {
                $result = $change();

                if ($this->isAdministrator() && ! $this->hasEssentialPermissions()) {
                    throw ProtectedRoleException::cannotLoseAccess();
                }

                return $result;
            });

            // Another request may cache the old permissions before an outer transaction commits.
            DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());

            return $result;
        } finally {
            $this->isCheckingAccess = false;
            // The loaded permissions may describe a change that was rolled back.
            $this->unsetRelation('permissions');
        }
    }

    private function hasEssentialPermissions(): bool
    {
        $names = array_column(Permission::essential(), 'value');

        return $this->permissions()->whereIn('name', $names)->count() === count($names);
    }
}
