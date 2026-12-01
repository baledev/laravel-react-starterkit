<?php

namespace App\Actions\Invitations;

use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateActivationLink
{
    /**
     * Put the account into the pending state and create a new activation link.
     *
     * Every existing way into the account is revoked: the password, active
     * sessions, the "remember me" cookie, two-factor settings and passkeys.
     * Only the hash of the token is stored, so the link cannot be shown again.
     *
     * The host and protocol of the link follow the current request, or
     * APP_URL when called from the console.
     *
     * The last active administrator is refused, unless access is being
     * recovered from the console.
     *
     * @return array{url: string, expiresAt: CarbonInterface}
     *
     * @throws LastAdministratorException
     */
    public function handle(User $user, bool $isRecovery = false): array
    {
        $token = Str::random(64);
        $expiresAt = now()->addHours(config()->integer('invitation.expires_in_hours'));

        DB::transaction(function () use ($user, $token, $expiresAt, $isRecovery): void {
            $user->forceFill([
                'password' => Str::random(40),
                'remember_token' => Str::random(60),
                'is_active' => false,
                'activation_token' => User::hashActivationToken($token),
                'token_expires_at' => $expiresAt,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);

            $isRecovery ? $user->saveWithoutAdministratorCheck() : $user->save();

            $user->passkeys()->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config()->string('session.table'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }
        });

        return [
            'url' => route('activation.show', ['token' => $token]),
            'expiresAt' => $expiresAt,
        ];
    }
}
