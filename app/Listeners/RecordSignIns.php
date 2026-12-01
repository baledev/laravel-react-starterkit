<?php

namespace App\Listeners;

use App\Actions\Audit\RecordSignIn;
use App\Enums\SignInMethod;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Keep the sign-in history. A rejected passkey fires no event, so it is
 * recorded where its exception is rendered, in bootstrap/app.php.
 */
class RecordSignIns
{
    public function __construct(private RecordSignIn $recordSignIn) {}

    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $guard = Auth::guard($event->guard);

        $method = match (true) {
            $guard->viaRemember() => SignInMethod::RememberMe,
            request()->routeIs('passkey.login') => SignInMethod::Passkey,
            request()->routeIs('two-factor.login.store') => SignInMethod::TwoFactor,
            default => SignInMethod::Password,
        };

        // An inactive account is signed out again by EnsureAccountIsActive.
        $this->recordSignIn->handle($event->user->is_active, $method, $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;
        $email = is_string($email) ? $email : null;
        $user = $event->user;

        // Fortify does not name the account when its password check is replaced.
        if (! $user instanceof User && $email !== null) {
            $user = User::query()->where('email', $email)->first();
        }

        $this->recordSignIn->handle(false, SignInMethod::Password, $user instanceof User ? $user : null, $email);
    }

    public function handleTwoFactorFailure(TwoFactorAuthenticationFailed $event): void
    {
        $this->recordSignIn->handle(false, SignInMethod::TwoFactor, $event->user);
    }
}
