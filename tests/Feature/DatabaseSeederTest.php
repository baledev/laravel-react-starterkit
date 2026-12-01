<?php

use App\Models\User;

it('creates the test administrator in the local environment', function () {
    app()->detectEnvironment(fn (): string => 'local');

    $this->artisan('db:seed')->assertSuccessful();

    expect(User::where('email', 'test@example.com')->sole()->can('manage-users'))->toBeTrue();
});

it('creates no account outside the local environment', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0);
});
