<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Exceptions\LastAdministratorException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeactivateAccount
{
    public function __construct(
        private RevokeCredentials $revokeCredentials,
        private RecordAuditLog $recordAuditLog,
    ) {}

    /**
     * Shut an account out until an administrator generates a new activation link.
     *
     * Every existing way into the account is revoked, including an activation
     * link that has not been used yet.
     *
     * @throws LastAdministratorException
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // A fresh, locked row, so an activation made at the same moment is not missed.
            $account = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($account->deactivated_at !== null) {
                return;
            }

            $account->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'activation_token' => null,
                'token_expires_at' => null,
            ])->save();

            $this->revokeCredentials->handle($account);
            $this->recordAuditLog->handle(AuditEvent::UserDeactivated, $account);
        });
    }
}
