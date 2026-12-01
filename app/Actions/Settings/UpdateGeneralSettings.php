<?php

namespace App\Actions\Settings;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\GeneralSettings;
use Illuminate\Support\Facades\DB;

class UpdateGeneralSettings
{
    public function __construct(private GeneralSettings $settings, private RecordAuditLog $audit) {}

    /**
     * Save the given values and record what changed. The audit entry names the
     * actor as its subject, since settings belong to neither an account nor a role.
     *
     * @param  array<string, string|null>  $values
     */
    public function handle(User $actor, array $values): void
    {
        DB::transaction(function () use ($actor, $values): void {
            $changes = [];

            foreach ($values as $key => $value) {
                $old = $this->settings->get($key);

                if ($old !== $value) {
                    $changes[$key] = ['old' => $old, 'new' => $value];
                }
            }

            if ($changes === []) {
                return;
            }

            $this->settings->set($values);
            $this->audit->handle(AuditEvent::SettingsUpdated, $actor, $changes, $actor);
        });
    }
}
