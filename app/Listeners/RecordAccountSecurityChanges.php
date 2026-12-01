<?php

namespace App\Listeners;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Models\User;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * Add the changes people make to their own two-factor settings and passkeys to
 * the audit log. Credentials removed by RevokeCredentials are covered by the
 * entry of the action that revoked them.
 */
class RecordAccountSecurityChanges
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->record(AuditEvent::TwoFactorEnabled, $event->user);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        // Abandoning a setup that was never confirmed also "disables" it.
        if ($event->user->wasChanged('two_factor_confirmed_at')) {
            $this->record(AuditEvent::TwoFactorDisabled, $event->user);
        }
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->record(AuditEvent::RecoveryCodesGenerated, $event->user);
    }

    public function handlePasskeyRegistered(PasskeyRegistered $event): void
    {
        $this->record(AuditEvent::PasskeyAdded, $event->user, [
            'passkey' => ['old' => null, 'new' => (string) $event->passkey->getAttribute('name')],
        ]);
    }

    public function handlePasskeyDeleted(PasskeyDeleted $event): void
    {
        $this->record(AuditEvent::PasskeyRemoved, $event->user, [
            'passkey' => ['old' => (string) $event->passkey->getAttribute('name'), 'new' => null],
        ]);
    }

    /**
     * @param  array<string, array{old: string|null, new: string|null}>  $changes
     */
    private function record(AuditEvent $event, mixed $user, array $changes = []): void
    {
        if ($user instanceof User) {
            $this->recordAuditLog->handle($event, $user, $changes);
        }
    }
}
