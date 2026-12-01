<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Admin'])->assignRole('admin');
});

/**
 * @return list<string>
 */
function permissionsOf(string $role): array
{
    return Role::findByName($role)->permissions()->orderBy('name')->pluck('name')->all();
}

dataset('role management requests', [
    'list' => ['get', 'admin.roles.index'],
    'create form' => ['get', 'admin.roles.create'],
    'create' => ['post', 'admin.roles.store'],
    'edit form' => ['get', 'admin.roles.edit'],
    'update' => ['put', 'admin.roles.update'],
]);

it('redirects guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route, ['role' => Role::findByName('staff')]))->assertRedirect(route('login'));
})->with('role management requests');

it('forbids users without permission to manage roles', function (string $method, string $route) {
    // Managing users is not enough.
    $user = User::factory()->create()->givePermissionTo('manage-users');

    $this->actingAs($user)
        ->{$method}(route($route, ['role' => Role::findByName('staff')]), [
            'name' => 'changed',
            'permissions' => ['manage-roles'],
        ])
        ->assertForbidden();

    expect(Role::orderBy('name')->pluck('name')->all())->toBe(['admin', 'staff'])
        ->and(permissionsOf('staff'))->toBe([]);
})->with('role management requests');

it('tells the frontend what the user may do', function (string $role, bool $expected) {
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can', collect(Permission::cases())->mapWithKeys(
                fn (Permission $permission): array => [$permission->key() => $expected],
            )->all()));
})->with([
    'admin' => ['admin', true],
    'staff' => ['staff', false],
]);

it('lists roles with their permissions and number of users', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.roles.index', ['sort' => 'users_count', 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles.data', 2)
            ->where('roles.data.0.name', 'admin')
            ->where('roles.data.0.permissions', array_map(fn (Permission $permission): string => $permission->label(), Permission::cases()))
            ->where('roles.data.0.usersCount', 1)
            ->where('roles.data.1.name', 'staff')
            ->where('roles.data.1.permissions', [])
            ->where('roles.data.1.usersCount', 0));
});

it('searches roles by name', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.roles.index', ['search' => 'STA']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('roles.data', 1)
            ->where('roles.data.0.name', 'staff'));
});

it('offers every permission in the create form', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.roles.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/create')
            ->where('permissions.0.value', 'manage-users')
            ->where('permissions.1.value', 'manage-roles')
            ->where('permissions.0.locked', false));
});

it('locks the essential permissions in the form of the administrator role only', function (string $role, bool $locked) {
    $this->actingAs($this->admin)
        ->get(route('admin.roles.edit', Role::findByName($role)))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/edit')
            ->where('role.name', $role)
            ->where('role.isAdministrator', $locked)
            ->where('permissions.0.locked', $locked)
            ->where('permissions.1.locked', $locked));
})->with([
    'admin' => ['admin', true],
    'staff' => ['staff', false],
]);

it('creates a role with permissions', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'Supervisor', 'permissions' => ['manage-users']])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles.index'))
        ->assertInertiaFlash('toast.type', 'success');

    expect(permissionsOf('Supervisor'))->toBe(['manage-users']);
});

it('creates a role without permissions', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'viewer'])
        ->assertSessionHasNoErrors();

    expect(permissionsOf('viewer'))->toBe([]);
});

it('rejects invalid input', function (array $input, string $field) {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'viewer', ...$input])
        ->assertSessionHasErrors($field);

    expect(Role::count())->toBe(2);
})->with([
    'no name' => [['name' => ''], 'name'],
    'name that is not text' => [['name' => ['viewer']], 'name'],
    'name that is too long' => [['name' => str_repeat('a', 51)], 'name'],
    'name read as a list of roles' => [['name' => 'viewer|admin'], 'name'],
    'name read as an id' => [['name' => '12'], 'name'],
    'taken name' => [['name' => 'staff'], 'name'],
    'taken name in another case' => [['name' => 'Admin'], 'name'],
    'unknown permission' => [['permissions' => ['manage-everything']], 'permissions.0'],
    'repeated permission' => [['permissions' => ['manage-users', 'manage-users']], 'permissions.0'],
    'permissions that are not a list' => [['permissions' => 'manage-users'], 'permissions'],
]);

it('renames a role and replaces its permissions, which its users get at once', function () {
    $role = Role::findByName('staff');
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();

    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $role), ['name' => 'Staff', 'permissions' => ['manage-users']])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles.index'))
        ->assertInertiaFlash('toast.type', 'success');

    expect($role->refresh()->name)->toBe('Staff')
        ->and(permissionsOf('Staff'))->toBe(['manage-users']);

    $this->actingAs($user->fresh())->get(route('admin.users.index'))->assertOk();
});

it('removes every permission of a role when none is chosen', function () {
    $role = Role::findByName('staff')->givePermissionTo('manage-users');

    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $role), ['name' => 'staff'])
        ->assertSessionHasNoErrors();

    expect(permissionsOf('staff'))->toBe([]);
});

it('keeps the essential permissions of the administrator role', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', Role::findByName('admin')), ['name' => 'admin'])
        ->assertSessionHasNoErrors();

    expect(permissionsOf('admin'))->toBe(['manage-roles', 'manage-users']);
});

it('does not rename the administrator role', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', Role::findByName('admin')), ['name' => 'owner'])
        ->assertSessionHasErrors('name');

    expect(Role::orderBy('name')->pluck('name')->all())->toBe(['admin', 'staff']);
});

it('refuses to leave nobody who can manage users, keeping the role as it was', function () {
    $role = Role::create(['name' => 'supervisor'])->givePermissionTo('manage-users', 'manage-roles');
    $supervisor = User::factory()->create()->assignRole($role);
    $this->admin->delete();

    $this->actingAs($supervisor)
        ->from(route('admin.roles.edit', $role))
        ->put(route('admin.roles.update', $role), ['name' => 'lead', 'permissions' => ['manage-roles']])
        ->assertRedirect(route('admin.roles.edit', $role))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'At least one active administrator must remain.']);

    expect($role->refresh()->name)->toBe('supervisor')
        ->and(permissionsOf('supervisor'))->toBe(['manage-roles', 'manage-users'])
        ->and($supervisor->fresh()->can('manage-users'))->toBeTrue();
});

it('sends people who take away their own access to the dashboard', function () {
    $role = Role::create(['name' => 'supervisor'])->givePermissionTo('manage-roles');
    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->put(route('admin.roles.update', $role), ['name' => 'supervisor'])
        ->assertRedirect(route('dashboard'));
});

it('does not open roles of another guard', function (string $method, string $route) {
    $role = Role::create(['name' => 'machine', 'guard_name' => 'api']);

    $this->actingAs($this->admin)
        ->{$method}(route($route, $role), ['name' => 'changed'])
        ->assertNotFound();

    expect($role->refresh()->name)->toBe('machine');
})->with([
    'edit form' => ['get', 'admin.roles.edit'],
    'update' => ['put', 'admin.roles.update'],
]);
