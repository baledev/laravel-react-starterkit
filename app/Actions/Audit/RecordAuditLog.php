<?php

namespace App\Actions\Audit;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RecordAuditLog
{
    /**
     * Add a change to the audit log.
     *
     * The actor is the signed-in user unless one is given. Outside an HTTP
     * request, such as in a console command or a seeder, there is no actor and
     * no IP address.
     *
     * @param  array<string, array{old: string|list<string>|null, new: string|list<string>|null}>  $changes
     */
    public function handle(AuditEvent $event, User|Role $subject, array $changes = [], ?User $actor = null): void
    {
        // A console command has a stand-in request, which matches no route. The guard
        // is left alone there, since resolving it also starts the session store.
        $request = request()->route() === null ? null : request();
        $actor ??= $request === null ? null : Auth::user();

        AuditLog::create([
            'event' => $event,
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'actor_email' => $actor?->email,
            'subject_type' => $subject instanceof User ? 'user' : 'role',
            'subject_id' => $subject->getKey(),
            'subject_label' => $subject instanceof User ? $subject->email : $subject->name,
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => $request?->ip(),
        ]);
    }
}
