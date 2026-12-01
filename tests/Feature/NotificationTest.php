<?php

use App\Models\User;
use App\Notifications\AccountActivated;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create(['name' => 'Admin'])->assignRole('admin');
});

function notifyAdmin(User $admin, string $name = 'Budi'): void
{
    $admin->notify(new AccountActivated(User::factory()->create(['name' => $name])));
}

it('tells the administrators when an invited user activates their account', function () {
    $staff = User::factory()->create()->assignRole('staff');
    $inactiveAdmin = User::factory()->pending('other')->create()->assignRole('admin');
    $invited = User::factory()->pending('valid-token')->create(['name' => 'Budi']);

    $this->post(route('activation.store', 'valid-token'), [
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertSessionHasNoErrors();

    expect($this->admin->notifications)->toHaveCount(1)
        ->and($this->admin->notifications->first()->data)->toMatchArray([
            'message' => '{{name}} activated their account.',
            'params' => ['name' => 'Budi'],
        ])
        ->and($staff->notifications)->toHaveCount(0)
        ->and($inactiveAdmin->notifications)->toHaveCount(0)
        ->and($invited->notifications)->toHaveCount(0);
});

it('sends nothing when the link cannot be used', function () {
    Notification::fake();

    $this->post(route('activation.store', 'unknown'), [
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertSessionHasErrors('token');

    Notification::assertNothingSent();
});

it('shares the number of unread notifications', function () {
    notifyAdmin($this->admin);
    notifyAdmin($this->admin, 'Citra');
    $this->admin->notifications()->first()->markAsRead();

    $this->actingAs($this->admin)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotifications', 1));
});

it('lists only the notifications of the signed-in user, newest first', function () {
    $other = User::factory()->create()->assignRole('admin');

    notifyAdmin($this->admin, 'Budi');
    $this->travel(1)->minute();
    notifyAdmin($this->admin, 'Citra');
    notifyAdmin($other, 'Dewi');

    $this->actingAs($this->admin)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->where('notifications.data', fn ($rows) => collect($rows)->pluck('params.name')->all() === ['Citra', 'Budi'])
            ->where('notifications.data.0.url', fn (string $url) => str_starts_with($url, '/admin/users'))
            ->where('query.direction', 'desc'));
});

it('filters by read state', function () {
    notifyAdmin($this->admin, 'Budi');
    notifyAdmin($this->admin, 'Citra');
    $this->admin->notifications->first(fn ($notification) => $notification->data['params']['name'] === 'Budi')->markAsRead();

    $names = fn (string $status) => $this->actingAs($this->admin)
        ->get(route('notifications.index', ['filters' => ['status' => [$status]]]))
        ->viewData('page')['props']['notifications']['data'];

    expect(collect($names('unread'))->pluck('params.name')->all())->toBe(['Citra'])
        ->and(collect($names('read'))->pluck('params.name')->all())->toBe(['Budi']);
});

it('marks one notification as read', function () {
    notifyAdmin($this->admin);
    $notification = $this->admin->notifications()->firstOrFail();

    $this->actingAs($this->admin)->from(route('notifications.index'))
        ->patch(route('notifications.update', $notification))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('cannot mark the notification of someone else as read', function () {
    $other = User::factory()->create();
    notifyAdmin($other);
    $notification = $other->notifications()->firstOrFail();

    $this->actingAs($this->admin)->patch(route('notifications.update', $notification))->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('marks every notification of the user as read and leaves those of others alone', function () {
    $other = User::factory()->create();
    notifyAdmin($this->admin);
    notifyAdmin($this->admin, 'Citra');
    notifyAdmin($other);

    $this->actingAs($this->admin)->post(route('notifications.read-all'))->assertRedirect();

    expect($this->admin->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

it('requires a signed-in user', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});
