<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\GeneralSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake(config('attachments.disk'));
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('admin');
});

function generalValues(array $overrides = []): array
{
    return [
        'app_name' => 'Acme Portal',
        'company_name' => 'Acme Ltd',
        'tagline' => 'Everything in one place',
        'support_email' => 'help@acme.test',
        'website_url' => 'https://acme.test',
        ...$overrides,
    ];
}

test('settings opens on general for those who may manage settings and on profile for others', function () {
    $this->actingAs($this->admin)->get('/settings')->assertRedirect(route('general.edit'));

    $this->actingAs(User::factory()->create())->get('/settings')->assertRedirect(route('profile.edit'));
});

test('only users with the permission can use the general settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('general.edit'))->assertForbidden();
    $this->actingAs($user)->put(route('general.update'), generalValues())->assertForbidden();
    $this->actingAs($user)
        ->post(route('general.logo.update'), ['logo' => UploadedFile::fake()->image('l.png', 100, 100)])
        ->assertForbidden();
    $this->actingAs($user)->delete(route('general.logo.destroy'))->assertForbidden();

    auth()->logout();

    $this->get(route('general.edit'))->assertRedirect(route('login'));
});

test('the general settings page shows the current values', function () {
    $this->actingAs($this->admin)
        ->get(route('general.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/general')
            ->where('settings.app_name', config('app.name'))
            ->where('settings.company_name', null));
});

test('general settings can be saved, shared with every page and recorded', function () {
    $this->actingAs($this->admin)
        ->put(route('general.update'), generalValues())
        ->assertSessionHasNoErrors();

    $settings = app(GeneralSettings::class);
    expect($settings->appName())->toBe('Acme Portal')
        ->and($settings->companyName())->toBe('Acme Ltd');

    $this->actingAs($this->admin)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('companyName', 'Acme Ltd')
            ->where('logoUrl', null));

    $log = AuditLog::query()->where('event', AuditEvent::SettingsUpdated)->sole();
    expect($log->actor_id)->toBe($this->admin->id)
        ->and($log->changes['app_name']['new'])->toBe('Acme Portal');
});

test('saving unchanged settings records nothing and blank optional fields are cleared', function () {
    $this->actingAs($this->admin)->put(route('general.update'), generalValues());
    $this->actingAs($this->admin)->put(route('general.update'), generalValues());

    expect(AuditLog::query()->where('event', AuditEvent::SettingsUpdated)->count())->toBe(1);

    $this->actingAs($this->admin)->put(route('general.update'), generalValues(['company_name' => '', 'tagline' => null]));

    expect(app(GeneralSettings::class)->companyName())->toBeNull();
});

test('invalid general settings are rejected', function (array $overrides, string $field) {
    $this->actingAs($this->admin)
        ->put(route('general.update'), generalValues($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [['app_name' => ''], 'app_name'],
    'name too long' => [['app_name' => str_repeat('a', 101)], 'app_name'],
    'bad email' => [['support_email' => 'nope'], 'support_email'],
    'bad url' => [['website_url' => 'javascript:alert(1)'], 'website_url'],
]);

test('a logo can be uploaded, replaces the previous one and is visible to guests', function () {
    $disk = Storage::disk(config('attachments.disk'));

    $this->actingAs($this->admin)
        ->post(route('general.logo.update'), ['logo' => UploadedFile::fake()->image('a.png', 300, 300)])
        ->assertSessionHasNoErrors();

    $first = app(GeneralSettings::class)->logoPath();
    $disk->assertExists($first);

    $this->actingAs($this->admin)
        ->post(route('general.logo.update'), ['logo' => UploadedFile::fake()->image('b.png', 300, 300)]);

    $second = app(GeneralSettings::class)->logoPath();
    expect($second)->not->toBe($first);
    $disk->assertExists($second);
    $disk->assertMissing($first);

    $this->actingAs($this->admin)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('logoUrl', fn (string $url) => str_starts_with($url, route('branding.logo', absolute: false))));

    auth()->logout();

    $this->get(route('branding.logo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('invalid logos are rejected', function (UploadedFile $file) {
    $this->actingAs($this->admin)
        ->post(route('general.logo.update'), ['logo' => $file])
        ->assertSessionHasErrors('logo');

    expect(app(GeneralSettings::class)->logoPath())->toBeNull();
})->with([
    'not an image' => fn () => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    'too large' => fn () => UploadedFile::fake()->image('big.png', 200, 200)->size(3000),
    'too many pixels' => fn () => UploadedFile::fake()->image('wide.png', 3000, 100),
]);

test('a logo can be removed', function () {
    $this->actingAs($this->admin)
        ->post(route('general.logo.update'), ['logo' => UploadedFile::fake()->image('a.png', 200, 200)]);

    $path = app(GeneralSettings::class)->logoPath();

    $this->actingAs($this->admin)->delete(route('general.logo.destroy'))->assertSessionHasNoErrors();

    expect(app(GeneralSettings::class)->logoPath())->toBeNull();
    Storage::disk(config('attachments.disk'))->assertMissing($path);
    $this->get(route('branding.logo'))->assertNotFound();
});
