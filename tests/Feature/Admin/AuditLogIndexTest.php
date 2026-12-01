<?php

use App\Enums\AuditEvent;
use App\Enums\SignInMethod;
use App\Models\AuditLog;
use App\Models\SignIn;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['email' => 'admin@office.test'])->assignRole('admin');
    AuditLog::query()->delete();
});

/**
 * @param  array<string, mixed>  $query
 * @param  list<int>  $ids
 */
function expectListed(string $route, string $prop, array $query, array $ids): void
{
    test()->actingAs(test()->admin)
        ->get(route($route, $query))
        ->assertInertia(fn (Assert $page) => $page
            ->where("{$prop}.data", fn ($rows) => collect($rows)->pluck('id')->all() === $ids));
}

dataset('audit pages', ['admin.audit-log.index', 'admin.sign-ins.index']);

it('redirects guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('audit pages');

it('forbids users without permission to view the audit log', function (string $route) {
    $user = User::factory()->create()->givePermissionTo('manage-users', 'manage-roles');

    $this->actingAs($user)->get(route($route))->assertForbidden();
})->with('audit pages');

it('opens for a user who may only view the audit log', function (string $route) {
    $user = User::factory()->create()->givePermissionTo('view-audit-log');

    $this->actingAs($user)->get(route($route))->assertOk();
})->with('audit pages');

it('shows who changed what, without counting the pages', function () {
    $log = AuditLog::factory()->create([
        'event' => AuditEvent::UserRolesChanged,
        'actor_id' => $this->admin->id,
        'actor_name' => 'Admin',
        'actor_email' => 'admin@office.test',
        'subject_label' => 'budi@office.test',
        'changes' => ['roles' => ['old' => ['staff'], 'new' => ['admin', 'auditor']]],
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/audit-log/index')
            ->missing('logs.total')
            ->where('logs.data.0', [
                'id' => $log->id,
                'createdAt' => $log->created_at->toIso8601String(),
                'event' => 'Account roles changed',
                'actor' => ['name' => 'Admin', 'email' => 'admin@office.test'],
                'subject' => ['type' => 'user', 'label' => 'budi@office.test'],
                'changes' => [['field' => 'roles', 'old' => 'staff', 'new' => 'admin, auditor']],
                'ipAddress' => null,
            ]));
});

it('lists the newest changes first, and can reverse the order', function () {
    $old = AuditLog::factory()->create(['created_at' => now()->subDay()]);
    $new = AuditLog::factory()->create();

    expectListed('admin.audit-log.index', 'logs', [], [$new->id, $old->id]);
    expectListed('admin.audit-log.index', 'logs', ['direction' => 'asc'], [$old->id, $new->id]);
});

it('searches the actor and the affected record', function (string $search) {
    $match = AuditLog::factory()->create([
        'actor_name' => 'Citra',
        'actor_email' => 'citra@farm.test',
        'subject_label' => 'supervisor',
    ]);
    AuditLog::factory()->create(['subject_label' => 'budi@office.test']);

    expectListed('admin.audit-log.index', 'logs', ['search' => $search], [$match->id]);
})->with(['CITRA', 'farm', 'supervis']);

it('filters changes by event', function () {
    $match = AuditLog::factory()->create(['event' => AuditEvent::RoleDeleted]);
    AuditLog::factory()->create(['event' => AuditEvent::UserDeleted]);

    expectListed('admin.audit-log.index', 'logs', ['filters' => ['event' => ['role.deleted']]], [$match->id]);
});

it('lists sign-ins newest first', function () {
    $old = SignIn::factory()->create(['created_at' => now()->subDay()]);
    $new = SignIn::factory()->create();

    expectListed('admin.sign-ins.index', 'signIns', [], [$new->id, $old->id]);
});

it('searches sign-ins by email and IP address', function (string $search) {
    $match = SignIn::factory()->create(['email' => 'citra@farm.test', 'ip_address' => '10.1.2.3']);
    SignIn::factory()->create(['email' => 'budi@office.test', 'ip_address' => '192.168.0.1']);

    expectListed('admin.sign-ins.index', 'signIns', ['search' => $search], [$match->id]);
})->with(['FARM', '10.1.']);

it('filters sign-ins by result and method', function () {
    $failed = SignIn::factory()->failed()->create(['method' => SignInMethod::Passkey]);
    $successful = SignIn::factory()->create();

    expectListed('admin.sign-ins.index', 'signIns', ['filters' => ['result' => ['failed']]], [$failed->id]);
    expectListed('admin.sign-ins.index', 'signIns', ['filters' => ['result' => ['successful']]], [$successful->id]);
    expectListed('admin.sign-ins.index', 'signIns', ['filters' => ['result' => ['successful', 'failed']]], [$successful->id, $failed->id]);
    expectListed('admin.sign-ins.index', 'signIns', ['filters' => ['method' => ['passkey']]], [$failed->id]);
});
