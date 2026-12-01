<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\DataTableRequest;
use Spatie\Permission\Models\Role;

class UserIndexRequest extends DataTableRequest
{
    /** @var list<string>|null */
    private ?array $roleNames = null;

    /**
     * Get the roles that accounts can have.
     *
     * @return list<string>
     */
    public function roleNames(): array
    {
        return $this->roleNames ??= array_values(Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): string => $role->name)
            ->all());
    }

    protected function sortableColumns(): array
    {
        return ['name', 'email'];
    }

    protected function filterOptions(): array
    {
        return [
            'role' => $this->roleNames(),
            'status' => ['active', 'pending', 'expired', 'deactivated'],
        ];
    }
}
