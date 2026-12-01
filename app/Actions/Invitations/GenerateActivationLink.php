<?php

namespace App\Actions\Invitations;

use App\Actions\Audit\RecordAuditLog;
use App\Actions\Users\RevokeCredentials;
use App\Enums\AuditEvent;
use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateActivationLink
{
    public function __construct(
        private RevokeCredentials $revokeCredentials,
        private RecordAuditLog $recordAuditLog,
    ) {}

    /**
     * Put the account into the pending state and create a new activation link.
     * This also reactivates a deactivated account.
     *
     * Every existing way into the account is revoked (see RevokeCredentials).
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
                'is_active' => false,
                'deactivated_at' => null,
                'activation_token' => User::hashActivationToken($token),
                'token_expires_at' => $expiresAt,
            ]);

            $isRecovery ? $user->saveWithoutAdministratorCheck() : $user->save();

            $this->revokeCredentials->handle($user);
            $this->recordAuditLog->handle(AuditEvent::ActivationLinkGenerated, $user);
        });

        return [
            'url' => route('activation.show', ['token' => $token]),
            'expiresAt' => $expiresAt,
        ];
    }
}
