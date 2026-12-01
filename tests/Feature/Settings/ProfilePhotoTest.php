<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake(config('attachments.disk'));
});

test('a profile photo can be uploaded and replaces the previous one', function () {
    $user = User::factory()->create();
    $disk = Storage::disk(config('attachments.disk'));

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('first.jpg', 300, 300)])
        ->assertSessionHasNoErrors();

    $first = $user->refresh()->avatar_path;
    $disk->assertExists($first);

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('second.png', 300, 300)])
        ->assertSessionHasNoErrors();

    $second = $user->refresh()->avatar_path;
    expect($second)->not->toBe($first);
    $disk->assertExists($second);
    $disk->assertMissing($first);
});

test('the new photo is shared with the page without leaking its path', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg', 200, 200)]);

    $this->actingAs($user->refresh())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', fn (string $url) => str_starts_with($url, route('users.avatar', $user, absolute: false)))
            ->missing('auth.user.avatar_path'));
});

test('invalid photos are rejected', function (UploadedFile $file) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => $file])
        ->assertSessionHasErrors('photo');

    expect($user->refresh()->avatar_path)->toBeNull();
})->with([
    'not an image' => fn () => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    'too large' => fn () => UploadedFile::fake()->image('big.jpg', 200, 200)->size(3000),
    'too many pixels' => fn () => UploadedFile::fake()->image('wide.jpg', 3000, 100),
]);

test('guests cannot upload a photo', function () {
    $this->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg')])
        ->assertRedirect(route('login'));
});

test('a profile photo can be removed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg', 200, 200)]);

    $path = $user->refresh()->avatar_path;

    $this->actingAs($user)
        ->delete(route('profile.photo.destroy'))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->avatar_path)->toBeNull();
    Storage::disk(config('attachments.disk'))->assertMissing($path);
});

test('signed-in users can see a photo and guests cannot', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg', 200, 200)]);

    $this->actingAs(User::factory()->create())
        ->get(route('users.avatar', $user))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    auth()->logout();

    $this->get(route('users.avatar', $user))->assertRedirect(route('login'));
});

test('a user without a photo has no avatar to show', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('users.avatar', $user))->assertNotFound();
});

test('deleting a user removes the photo file', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg', 200, 200)]);

    $path = $user->refresh()->avatar_path;

    $user->delete();

    Storage::disk(config('attachments.disk'))->assertMissing($path);
});
