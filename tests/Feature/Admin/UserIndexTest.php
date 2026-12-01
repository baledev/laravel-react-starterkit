<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->actingAs(User::factory()->create(['name' => 'Admin', 'email' => 'admin@office.test'])->assignRole('admin'));
});

/**
 * @param  array<string, mixed>  $query
 * @param  list<string>  $names
 */
function expectListedUsers(array $query, array $names): void
{
    test()->get(route('admin.users.index', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.data', fn ($users) => collect($users)->pluck('name')->all() === $names));
}

it('searches names and email addresses regardless of case', function (string $search, array $names) {
    User::factory()->create(['name' => 'Budi', 'email' => 'budi@farm.test']);
    User::factory()->create(['name' => 'Citra', 'email' => 'citra@butcher.test']);

    expectListedUsers(['search' => $search], $names);
})->with([
    'name' => ['BUD', ['Budi']],
    'email' => ['butcher', ['Citra']],
    'wildcards taken literally' => ['%', []],
]);

it('filters by role', function () {
    User::factory()->create(['name' => 'Budi'])->assignRole('staff');
    User::factory()->create(['name' => 'Citra']);

    expectListedUsers(['filters' => ['role' => ['staff']]], ['Budi']);
    expectListedUsers(['filters' => ['role' => ['staff', 'admin']]], ['Admin', 'Budi']);
});

it('filters by activation status', function (array $statuses, array $names) {
    User::factory()->pending('first')->create(['name' => 'Budi']);
    User::factory()->pending('second')->create(['name' => 'Citra', 'token_expires_at' => now()->subMinute()]);
    User::factory()->pending('third')->create(['name' => 'Dewi', 'token_expires_at' => null]);

    expectListedUsers(['filters' => ['status' => $statuses]], $names);
})->with([
    'active' => [['active'], ['Admin']],
    'pending' => [['pending'], ['Budi']],
    'expired' => [['expired'], ['Citra', 'Dewi']],
    'several' => [['active', 'pending'], ['Admin', 'Budi']],
]);

it('combines the search with filters', function () {
    User::factory()->create(['name' => 'Budi'])->assignRole('staff');
    User::factory()->pending('first')->create(['name' => 'Budiman'])->assignRole('staff');

    expectListedUsers(['search' => 'budi', 'filters' => ['status' => ['active']]], ['Budi']);
});

it('sorts by the requested column', function () {
    User::factory()->create(['name' => 'Budi', 'email' => 'z@office.test']);

    expectListedUsers(['sort' => 'name', 'direction' => 'desc'], ['Budi', 'Admin']);
    expectListedUsers(['sort' => 'email', 'direction' => 'asc'], ['Admin', 'Budi']);
});

it('paginates and keeps the query string in the page links', function () {
    User::factory()->count(10)->create();

    $this->get(route('admin.users.index', ['per_page' => 10, 'sort' => 'email']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 10)
            ->where('users.total', 11)
            ->where('users.next_page_url', fn (string $url) => str_contains($url, 'sort=email'))
            ->where('query.perPage', 10));
});

it('falls back to the defaults when the query string is unusable', function (array $query) {
    $this->get(route('admin.users.index', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('query.search', '')
            ->where('query.sort', 'name')
            ->where('query.direction', 'asc')
            ->where('query.perPage', 25)
            ->where('query.filters', ['role' => [], 'status' => []]));
})->with([
    'unknown values' => [['sort' => 'password', 'direction' => 'sideways', 'per_page' => 100000, 'filters' => ['status' => ['deleted'], 'secret' => ['x']]]],
    'wrong types' => [['search' => ['a'], 'sort' => ['name'], 'direction' => ['asc'], 'per_page' => ['a'], 'filters' => 'status']],
    'nested filter values' => [['filters' => ['role' => [['admin']]]]],
]);
