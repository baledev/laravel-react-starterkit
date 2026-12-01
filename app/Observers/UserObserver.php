<?php

namespace App\Observers;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Add the creation, renaming and deletion of accounts to the audit log. Other
 * changes are recorded by the code that means them, since the same columns are
 * also written for other reasons, such as rehashing a password.
 */
class UserObserver
{
    private const RECORDED = ['name', 'email'];

    public function __construct(private RecordAuditLog $recordAuditLog) {}

    public function created(User $user): void
    {
        $changes = [];

        foreach (self::RECORDED as $attribute) {
            $changes[$attribute] = ['old' => null, 'new' => (string) $user->getAttribute($attribute)];
        }

        $this->recordAuditLog->handle(AuditEvent::UserCreated, $user, $changes);
    }

    public function updated(User $user): void
    {
        $changes = [];

        foreach (self::RECORDED as $attribute) {
            if ($user->wasChanged($attribute)) {
                $changes[$attribute] = [
                    'old' => (string) $user->getOriginal($attribute),
                    'new' => (string) $user->getAttribute($attribute),
                ];
            }
        }

        if ($changes !== []) {
            $this->recordAuditLog->handle(AuditEvent::UserUpdated, $user, $changes);
        }
    }

    public function deleted(User $user): void
    {
        if ($user->avatar_path !== null) {
            Storage::disk(config()->string('attachments.disk'))->delete($user->avatar_path);
        }

        $changes = [];

        foreach (self::RECORDED as $attribute) {
            $changes[$attribute] = ['old' => (string) $user->getAttribute($attribute), 'new' => null];
        }

        $this->recordAuditLog->handle(AuditEvent::UserDeleted, $user, $changes);
    }
}
