<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('remembers the chosen language in a cookie, also for guests', function () {
    $response = $this->from(route('login'))->put(route('locale.update'), ['locale' => 'id']);

    $response->assertRedirect(route('login'));
    $response->assertCookie('locale', 'id', encrypted: false);
});

it('rejects a language that is not supported', function () {
    $this->put(route('locale.update'), ['locale' => 'xx'])
        ->assertSessionHasErrors('locale');

    $this->put(route('locale.update'))->assertSessionHasErrors('locale');
});

it('shares the language, the timezone and the available languages', function () {
    config(['app.display_timezone' => 'Asia/Jakarta']);

    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
        ->where('locale', 'en')
        ->where('timezone', 'Asia/Jakarta')
        ->where('translations', [])
        ->where('locales', [
            ['value' => 'en', 'label' => 'English (US)', 'shortLabel' => 'US'],
            ['value' => 'id', 'label' => 'Bahasa Indonesia (ID)', 'shortLabel' => 'ID'],
        ]));
});

it('uses the chosen language for the interface and for messages', function () {
    $this->withUnencryptedCookie('locale', 'id')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'id')
            ->where('translations.Log in', 'Masuk'));

    expect(app()->getLocale())->toBe('id')
        ->and(__('Remember me'))->toBe('Ingat saya')
        ->and(trans('validation.required', ['attribute' => 'nama']))->toBe('Nama wajib diisi.');
});

it('ignores a language cookie that is not supported', function () {
    $this->withUnencryptedCookie('locale', 'xx')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

it('shows the interface in the chosen language to signed in users as well', function () {
    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookie('locale', 'id')
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

it('stores dates in UTC whatever timezone they are shown in', function () {
    config(['app.display_timezone' => 'Asia/Jakarta']);

    expect(config('app.timezone'))->toBe('UTC')
        ->and(now()->timezoneName)->toBe('UTC');
});
