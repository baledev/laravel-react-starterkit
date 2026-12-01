<?php

use App\Enums\SignInMethod;
use App\Models\SignIn;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Actions\VerifyPasskey;

/**
 * A well formed passkey sign-in request, for a credential nobody has registered.
 *
 * @return array<string, mixed>
 */
function passkeyCredential(): array
{
    $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

    return [
        'id' => $encode('unknown'),
        'rawId' => $encode('unknown'),
        'type' => 'public-key',
        'response' => [
            'clientDataJSON' => $encode(json_encode([
                'type' => 'webauthn.get',
                'challenge' => $encode('challenge'),
                'origin' => 'http://localhost',
            ])),
            'authenticatorData' => $encode(str_repeat('a', 32)."\x01".str_repeat("\0", 4)),
            'signature' => $encode('signature'),
        ],
    ];
}

it('records a successful sign-in', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    $this->withHeader('User-Agent', 'Test Browser')
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->assertAuthenticated();

    expect(SignIn::sole())
        ->user_id->toBe($user->id)
        ->email->toBe($user->email)
        ->successful->toBeTrue()
        ->method->toBe(SignInMethod::Password)
        ->ip_address->toBe('127.0.0.1')
        ->user_agent->toBe('Test Browser')
        ->created_at->equalTo(now())->toBeTrue();
});

it('records a refused password against the account it was tried on', function (string $state, string $password) {
    $user = User::factory()->{$state}()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => $password]);

    $this->assertGuest();

    expect(SignIn::sole())
        ->user_id->toBe($user->id)
        ->successful->toBeFalse()
        ->method->toBe(SignInMethod::Password);
})->with([
    'wrong password' => ['unverified', 'wrong-password'],
    'deactivated account' => ['deactivated', 'password'],
    'pending account' => ['pending', 'password'],
]);

it('records an attempt on an unknown email address', function () {
    $this->post(route('login.store'), ['email' => 'nobody@office.test', 'password' => 'password']);

    expect(SignIn::sole())
        ->user_id->toBeNull()
        ->email->toBe('nobody@office.test')
        ->successful->toBeFalse();
});

it('cuts an oversized or invalid user agent down to what can be stored', function () {
    $this->withHeader('User-Agent', "\xB1\0".str_repeat('a', 600))
        ->post(route('login.store'), ['email' => 'nobody@office.test', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(mb_strlen(SignIn::sole()->user_agent))->toBe(500);
});

it('records the sign-in only after the two-factor code is accepted', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect(SignIn::count())->toBe(0);

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);

    $this->assertAuthenticated();

    expect(SignIn::sole())
        ->successful->toBeTrue()
        ->method->toBe(SignInMethod::TwoFactor);
});

it('records a refused two-factor code', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'wrong-code']);

    $this->assertGuest();

    expect(SignIn::sole())
        ->user_id->toBe($user->id)
        ->successful->toBeFalse()
        ->method->toBe(SignInMethod::TwoFactor);
});

it('records a passkey sign-in', function () {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);
    // Verifying the signature needs a real authenticator.
    $this->mock(VerifyPasskey::class)->shouldReceive('__invoke')->andReturn($passkey);

    $this->getJson(route('passkey.login-options'))->assertOk();
    $this->postJson(route('passkey.login'), ['credential' => passkeyCredential()])->assertOk();

    expect(SignIn::sole())
        ->user_id->toBe($user->id)
        ->successful->toBeTrue()
        ->method->toBe(SignInMethod::Passkey);
});

it('records a rejected passkey', function () {
    $this->getJson(route('passkey.login-options'))->assertOk();

    $this->postJson(route('passkey.login'), ['credential' => passkeyCredential()])
        ->assertJsonValidationErrors('credential');

    expect(SignIn::sole())
        ->user_id->toBeNull()
        ->email->toBeNull()
        ->successful->toBeFalse()
        ->method->toBe(SignInMethod::Passkey);
});

it('records a session restored by the remember me cookie', function () {
    $user = User::factory()->create();
    $recaller = Auth::guard('web')->getRecallerName();

    $cookie = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
        ->getCookie($recaller);

    // A later visit, after the session is gone.
    $this->flushSession();
    Auth::forgetGuards();

    $this->withCookie($recaller, $cookie->getValue())->get(route('dashboard'))->assertOk();

    expect(SignIn::query()->orderBy('id')->get()->pluck('method')->all())
        ->toBe([SignInMethod::Password, SignInMethod::RememberMe]);
});
