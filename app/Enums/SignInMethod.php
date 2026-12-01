<?php

namespace App\Enums;

/**
 * How someone signed in, or tried to.
 */
enum SignInMethod: string
{
    case Password = 'password';
    case TwoFactor = 'two-factor';
    case Passkey = 'passkey';
    case RememberMe = 'remember-me';

    public function label(): string
    {
        return match ($this) {
            self::Password => __('Password'),
            self::TwoFactor => __('Two-factor code'),
            self::Passkey => __('Passkey'),
            self::RememberMe => __('Remember me'),
        };
    }
}
