<?php

namespace App\Concerns;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Add changes to the roles and permissions of a user or role to the audit log.
 *
 * Only changes made through the model's own methods, to a saved model, are
 * recorded. Queries such as roles()->detach(), and changes made from the role's
 * or permission's side, are not.
 */
trait RecordsAccessChanges
{
    private bool $isRecordingAccess = false;

    /**
     * Apply a change, then record the roles and permissions it altered.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    private function recordingAccessChanges(Closure $change): mixed
    {
        // A sync removes before it adds, so only the outermost change is recorded.
        if ($this->isRecordingAccess || ! $this->exists) {
            return $change();
        }

        $this->isRecordingAccess = true;

        try {
            return DB::transaction(function () use ($change): mixed {
                $before = $this->accessNames();

                $result = $change();

                foreach ($this->accessNames() as $relation => $names) {
                    if ($names !== $before[$relation]) {
                        app(RecordAuditLog::class)->handle(
                            match (true) {
                                $this instanceof Role => AuditEvent::RolePermissionsChanged,
                                $relation === 'roles' => AuditEvent::UserRolesChanged,
                                default => AuditEvent::UserPermissionsChanged,
                            },
                            $this,
                            [$relation => ['old' => $before[$relation], 'new' => $names]],
                        );
                    }
                }

                return $result;
            });
        } finally {
            $this->isRecordingAccess = false;
        }
    }

    /**
     * Get the names of what is stored for the model right now.
     *
     * @return array<string, list<string>>
     */
    private function accessNames(): array
    {
        $relations = $this instanceof User
            ? ['roles' => $this->roles(), 'permissions' => $this->permissions()]
            : ['permissions' => $this->permissions()];

        $names = [];

        foreach ($relations as $key => $relation) {
            $names[$key] = array_values(array_map(strval(...), $relation->pluck('name')->sort()->all()));
        }

        return $names;
    }
}
