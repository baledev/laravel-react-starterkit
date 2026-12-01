<?php

namespace App\Actions\Invitations;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActivateAccount
{
    /**
     * Activate the account that owns the token and consume the token.
     *
     * Returns null when the token is unknown, already used or expired.
     */
    public function handle(string $token, string $password): ?User
    {
        return DB::transaction(function () use ($token, $password): ?User {
            // The row lock stops two simultaneous submits from using the same token.
            $user = User::query()->activatableWith($token)->lockForUpdate()->first();

            $user?->forceFill([
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
                'activation_token' => null,
                'token_expires_at' => null,
            ])->save();

            return $user;
        });
    }
}
