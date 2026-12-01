<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A change to an account or a role. Written by RecordAuditLog, never edited,
 * and pruned after the retention period.
 *
 * The actor and subject are copies, so the record outlives them.
 *
 * @property int $id
 * @property AuditEvent $event
 * @property int|null $actor_id Null when nobody was signed in, such as in the console
 * @property string|null $actor_name
 * @property string|null $actor_email
 * @property 'user'|'role' $subject_type
 * @property int $subject_id
 * @property string $subject_label
 * @property array<string, array{old: string|list<string>|null, new: string|list<string>|null}>|null $changes
 * @property string|null $ip_address
 * @property Carbon $created_at
 */
#[Unguarded]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory, MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Get the records older than the retention period.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = config()->integer('audit.retention_days.changes');

        return $days > 0
            ? static::query()->where('created_at', '<', now()->subDays($days))
            : static::query()->whereRaw('false');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'changes' => 'array',
        ];
    }
}
