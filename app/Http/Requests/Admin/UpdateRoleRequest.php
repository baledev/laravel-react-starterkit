<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Validation\Rule;

/**
 * A role is edited with the same fields and rules it is created with, except
 * that the administrator role keeps its name and essential permissions.
 */
class UpdateRoleRequest extends StoreRoleRequest
{
    /**
     * Determine whether the role belongs to the guard the role pages manage.
     */
    public function authorize(): bool
    {
        abort_unless($this->role()->guard_name === 'web', 404);

        return true;
    }

    public function permissionNames(): array
    {
        $names = parent::permissionNames();

        if (! $this->role()->isAdministrator()) {
            return $names;
        }

        // Their checkboxes are disabled, so the form does not send them.
        return array_values(array_unique([...$names, ...array_column(Permission::essential(), 'value')]));
    }

    protected function nameRules(): array
    {
        return $this->role()->isAdministrator()
            ? ['required', 'string', Rule::in([Role::ADMINISTRATOR])]
            : parent::nameRules();
    }

    protected function ignoredRole(): Role
    {
        return $this->role();
    }

    private function role(): Role
    {
        $role = $this->route('role');

        abort_unless($role instanceof Role, 404);

        return $role;
    }
}
