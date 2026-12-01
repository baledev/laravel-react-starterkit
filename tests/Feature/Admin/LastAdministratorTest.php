<?php

use App\Actions\Invitations\GenerateActivationLink;
use App\Actions\Users\DeactivateAccount;
use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

dataset('changes that remove an administrator', [
    'delete' => [fn (User $user) => $user->delete()],
    'deactivate' => [fn (User $user) => $user->forceFill(['is_active' => false])->save()],
    'regenerate the activation link' => [fn (User $user) => app(GenerateActivationLink::class)->handle($user)],
    'deactivate the account' => [fn (User $user) => app(DeactivateAccount::class)->handle($user)],
    'remove the role' => [fn (User $user) => $user->removeRole('admin')],
    'replace the role' => [fn (User $user) => $user->syncRoles('staff')],
]);

dataset('changes that revoke a direct permission', [
    'revoke' => [fn (User $user) => $user->revokePermissionTo('manage-users')],
    'sync' => [fn (User $user) => $user->syncPermissions([])],
]);

it('refuses to remove the last active administrator', function (Closure $change) {
    $admin = User::factory()->create()->assignRole('admin');
    // Neither of these can sign in and administer users.
    User::factory()->pending()->create()->assignRole('admin');
    User::factory()->create()->assignRole('staff');
    $password = $admin->password;

    expect(fn () => $change($admin))->toThrow(LastAdministratorException::class)
        ->and($admin->exists)->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->hasRole('admin'))->toBeTrue();

    $stored = User::findOrFail($admin->id);

    expect($stored->is_active)->toBeTrue()
        ->and($stored->password)->toBe($password)
        ->and($stored->activation_token)->toBeNull()
        ->and($stored->getRoleNames()->all())->toBe(['admin']);
})->with('changes that remove an administrator');

it('allows removing an administrator while another active one remains', function (Closure $change) {
    $admin = User::factory()->create()->assignRole('admin');
    $other = User::factory()->create()->assignRole('admin');

    $change($admin);

    expect(User::query()->where('is_active', true)->permission('manage-users')->pluck('id')->all())
        ->toBe([$other->id]);
})->with('changes that remove an administrator');

it('refuses to revoke the direct permission of the last administrator', function (Closure $change) {
    $admin = User::factory()->create()->givePermissionTo('manage-users');

    expect(fn () => $change($admin))->toThrow(LastAdministratorException::class)
        ->and(User::findOrFail($admin->id)->can('manage-users'))->toBeTrue();
})->with('changes that revoke a direct permission');

it('allows role changes that keep the last administrator able to manage users', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $admin->syncRoles('admin', 'staff');

    expect($admin->getRoleNames()->sort()->values()->all())->toBe(['admin', 'staff']);
});

it('allows deleting accounts that are not active administrators', function () {
    User::factory()->create()->assignRole('admin');
    $staff = User::factory()->create()->assignRole('staff');
    $pendingAdmin = User::factory()->pending()->create()->assignRole('admin');

    $staff->delete();
    $pendingAdmin->delete();

    expect(User::count())->toBe(1);
});

it('returns to the previous page with the reason when a request is refused', function () {
    $admin = User::factory()->create()->assignRole('admin');
    Route::middleware('web')->delete('test/administrator', fn () => $admin->delete());

    $this->from('/previous')
        ->delete('test/administrator')
        ->assertRedirect('/previous')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'At least one active administrator must remain.']);
});

it('keeps the last administrator signed in when they try to delete their own account', function () {
    config(['account.self_deletion' => true]);
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'error');

    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh())->not->toBeNull();
});

it('lets the console reset the only administrator to recover access', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->artisan('user:create-admin', ['email' => $admin->email])
        ->expectsConfirmation('This account is already active. Reset its password and generate a new activation link?', 'yes')
        ->assertSuccessful();

    expect($admin->refresh()->activationStatus())->toBe('pending');
});
