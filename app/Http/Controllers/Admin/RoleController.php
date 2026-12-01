<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleIndexRequest;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Show the roles.
     */
    public function index(RoleIndexRequest $request): Response
    {
        $search = $request->search();

        return Inertia::render('admin/roles/index', [
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->with('permissions:id,name')
                ->withCount('users')
                ->when($search !== '', fn (Builder $query) => $query->where('name', 'ilike', $request->searchPattern()))
                ->orderBy($request->sortColumn(), $request->sortDirection())
                ->orderBy('id')
                ->paginate($request->perPage())
                ->withQueryString()
                ->through(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $this->permissionLabels($role),
                    'usersCount' => (int) $role->getAttribute('users_count'),
                ]),
            'query' => $request->tableState(),
        ]);
    }

    /**
     * Show the form for a new role.
     */
    public function create(): Response
    {
        return Inertia::render('admin/roles/create', [
            'permissions' => $this->permissionOptions(),
        ]);
    }

    /**
     * Create a role with its permissions.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web']);
            $role->syncPermissions($request->permissionNames());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role created.')]);

        return to_route('admin.roles.index');
    }

    /**
     * Show the form of a role.
     */
    public function edit(Role $role): Response
    {
        abort_unless($role->guard_name === 'web', 404);

        return Inertia::render('admin/roles/edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'isAdministrator' => $role->isAdministrator(),
                'permissions' => $role->permissions->pluck('name')->all(),
            ],
            'permissions' => $this->permissionOptions($role),
        ]);
    }

    /**
     * Change the name and permissions of a role.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role): void {
            $role->fill(['name' => $request->validated('name')])->save();
            $role->syncPermissions($request->permissionNames());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        // People may take away their own access to the role pages.
        return $request->user()?->can(Permission::ManageRoles->value)
            ? to_route('admin.roles.index')
            : to_route('dashboard');
    }

    /**
     * Get the labels of the role's permissions, leaving out any the application no longer defines.
     *
     * @return list<string>
     */
    private function permissionLabels(Role $role): array
    {
        $labels = [];

        foreach (Permission::cases() as $permission) {
            if ($role->permissions->contains('name', $permission->value)) {
                $labels[] = $permission->label();
            }
        }

        return $labels;
    }

    /**
     * Get the permissions that can be chosen in a role form.
     *
     * @return list<array{value: string, label: string, description: string, locked: bool}>
     */
    private function permissionOptions(?Role $role = null): array
    {
        return array_map(fn (Permission $permission): array => [
            'value' => $permission->value,
            'label' => $permission->label(),
            'description' => $permission->description(),
            'locked' => ($role?->isAdministrator() ?? false) && in_array($permission, Permission::essential(), true),
        ], Permission::cases());
    }
}
