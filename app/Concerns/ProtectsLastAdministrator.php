<?php

namespace App\Concerns;

use App\Actions\Users\EnsureAdministratorRemains;
use App\Exceptions\LastAdministratorException;
use Closure;
use Spatie\Permission\Traits\HasRoles;

/**
 * Roles and permissions that refuse to delete, deactivate or demote the last
 * active administrator, with a LastAdministratorException.
 *
 * Only changes made through the model are checked. Queries that write to the
 * database directly, such as User::query()->delete() or roles()->detach(),
 * are not. Role and permission changes made through these methods are also
 * recorded in the audit log.
 */
trait ProtectsLastAdministrator
{
    use HasRoles {
        assignRole as private assignRoleUnchecked;
        givePermissionTo as private givePermissionToUnchecked;
        removeRole as private removeRoleUnchecked;
        syncRoles as private syncRolesUnchecked;
        revokePermissionTo as private revokePermissionToUnchecked;
        syncPermissions as private syncPermissionsUnchecked;
    }
    use RecordsAccessChanges;

    private bool $isCheckingAdministrators = false;

    /**
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if (! $this->exists || ! $this->isDirty('is_active') || $this->is_active) {
            return parent::save($options);
        }

        return $this->keepingAnAdministrator(fn (): bool => parent::save($options));
    }

    /**
     * Save without the check. Only for recovering access from the console,
     * where the account stays deactivated until its new activation link is used.
     */
    public function saveWithoutAdministratorCheck(): bool
    {
        return parent::save();
    }

    public function delete(): ?bool
    {
        return $this->keepingAnAdministrator(fn (): ?bool => parent::delete());
    }

    /**
     * @param  mixed  ...$roles
     */
    public function assignRole(...$roles): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->assignRoleUnchecked(...$roles));
    }

    /**
     * @param  mixed  ...$permissions
     */
    public function givePermissionTo(...$permissions): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->givePermissionToUnchecked(...$permissions));
    }

    /**
     * @param  mixed  ...$role
     */
    public function removeRole(...$role): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAnAdministrator(
            fn (): static => $this->removeRoleUnchecked(...$role),
        ));
    }

    /**
     * @param  mixed  ...$roles
     */
    public function syncRoles(...$roles): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAnAdministrator(
            fn (): static => $this->syncRolesUnchecked(...$roles),
        ));
    }

    /**
     * @param  mixed  $permission
     */
    public function revokePermissionTo($permission): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAnAdministrator(
            fn (): static => $this->revokePermissionToUnchecked($permission),
        ));
    }

    /**
     * @param  mixed  ...$permissions
     */
    public function syncPermissions(...$permissions): static
    {
        return $this->recordingAccessChanges(fn (): static => $this->keepingAnAdministrator(
            fn (): static => $this->syncPermissionsUnchecked(...$permissions),
        ));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    private function keepingAnAdministrator(Closure $change): mixed
    {
        // A sync removes before it adds, so only the outermost change is checked.
        if ($this->isCheckingAdministrators) {
            return $change();
        }

        $this->isCheckingAdministrators = true;

        try {
            return app(EnsureAdministratorRemains::class)->handle($change);
        } catch (LastAdministratorException $exception) {
            // The model still describes the change that was just rolled back, such as
            // a deleted account that would be inserted again by the next save.
            $this->exists = true;
            $this->refresh()->unsetRelation('roles')->unsetRelation('permissions');

            throw $exception;
        } finally {
            $this->isCheckingAdministrators = false;
        }
    }
}
