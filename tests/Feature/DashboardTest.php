<?php

use App\Enums\AuditEvent;
use App\Enums\SignInMethod;
use App\Models\AuditLog;
use App\Models\SignIn;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

it('sends no account or activity data to users without permission to see it', function () {
    $user = User::factory()->create()->givePermissionTo('manage-roles');

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->missingAll(['userStats', 'recentSignIns', 'failedSignIns', 'recentChanges']));
    expect($response->viewData('page'))->not->toHaveKey('deferredProps');
});

it('counts accounts by status after the page has loaded, for users who manage them', function () {
    $user = User::factory()->create()->givePermissionTo('manage-users');
    User::factory()->create();
    User::factory()->pending('first')->create();
    User::factory()->pending('second')->create();
    User::factory()->pending('third')->create();
    User::factory()->pending('stale')->create(['token_expires_at' => now()->subMinute()]);
    User::factory()->count(4)->deactivated()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->missing('userStats')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('userStats', ['total' => 10, 'active' => 2, 'pending' => 3, 'expired' => 1, 'deactivated' => 4])
            ->missingAll(['recentSignIns', 'failedSignIns', 'recentChanges'])));
    expect($response->viewData('page')['deferredProps'])->toBe(['users' => ['userStats']]);
});

it('shows the five latest sign-ins and changes to users who may view the audit log', function () {
    $this->freezeSecond();
    $user = User::factory()->create()->givePermissionTo('view-audit-log');
    AuditLog::query()->delete();
    $oneMinuteApart = fn (Sequence $sequence): array => ['created_at' => now()->subMinutes(6 - $sequence->index)];
    $signIns = SignIn::factory()->count(5)->sequence($oneMinuteApart)->create();
    $latestSignIn = SignIn::factory()->failed()->create(['email' => 'budi@office.test']);
    $changes = AuditLog::factory()->count(5)->sequence($oneMinuteApart)->create();
    $latestChange = AuditLog::factory()->create([
        'event' => AuditEvent::RoleDeleted,
        'actor_id' => $user->id,
        'actor_name' => 'Citra',
        'subject_label' => 'supervisor',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->missingAll(['recentSignIns', 'failedSignIns', 'recentChanges'])
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('recentSignIns', fn ($rows) => collect($rows)->pluck('id')->all() === [
                $latestSignIn->id, ...$signIns->reverse()->take(4)->pluck('id'),
            ])
            ->where('recentSignIns.0', [
                'id' => $latestSignIn->id,
                'createdAt' => now()->toIso8601String(),
                'email' => 'budi@office.test',
                'successful' => false,
                'method' => SignInMethod::Password->label(),
            ])
            ->where('recentChanges', fn ($rows) => collect($rows)->pluck('id')->all() === [
                $latestChange->id, ...$changes->reverse()->take(4)->pluck('id'),
            ])
            ->where('recentChanges.0', [
                'id' => $latestChange->id,
                'createdAt' => now()->toIso8601String(),
                'event' => 'Role deleted',
                'actor' => 'Citra',
                'subject' => 'supervisor',
            ])
            ->missing('userStats')));
});

it('counts only the sign-ins that failed in the last 24 hours', function () {
    $this->freezeSecond();
    $user = User::factory()->create()->givePermissionTo('view-audit-log');
    SignIn::factory()->failed()->create();
    SignIn::factory()->failed()->create(['created_at' => now()->subDay()]);
    SignIn::factory()->failed()->create(['created_at' => now()->subDay()->subSecond()]);
    SignIn::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('failedSignIns', 2)));
});
