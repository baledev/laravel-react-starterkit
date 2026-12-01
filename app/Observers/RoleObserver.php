<?php

namespace App\Observers;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Models\Role;

/**
 * Add the creation, renaming and deletion of roles to the audit log.
 */
class RoleObserver
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    public function created(Role $role): void
    {
        $this->recordAuditLog->handle(AuditEvent::RoleCreated, $role, [
            'name' => ['old' => null, 'new' => $role->name],
        ]);
    }

    public function updated(Role $role): void
    {
        if ($role->wasChanged('name')) {
            $this->recordAuditLog->handle(AuditEvent::RoleUpdated, $role, [
                'name' => ['old' => (string) $role->getOriginal('name'), 'new' => $role->name],
            ]);
        }
    }

    public function deleted(Role $role): void
    {
        $this->recordAuditLog->handle(AuditEvent::RoleDeleted, $role, [
            'name' => ['old' => $role->name, 'new' => null],
        ]);
    }
}
