<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RevokeCredentials
{
    /**
     * Remove every existing way into the account: the password, active sessions,
     * the "remember me" cookie, two-factor settings and passkeys.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'password' => Str::random(40),
                'remember_token' => Str::random(60),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->passkeys()->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config()->string('session.table'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }
        });
    }
}
