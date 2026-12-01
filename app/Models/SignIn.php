<?php

namespace App\Models;

use App\Enums\SignInMethod;
use Database\Factories\SignInFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A successful or failed sign-in. Written by RecordSignIn, never edited, and
 * pruned after the retention period.
 *
 * @property int $id
 * @property int|null $user_id Null when the attempt matched no account
 * @property string|null $email The address of the account, or the one that was typed
 * @property bool $successful
 * @property SignInMethod $method
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
#[Unguarded]
class SignIn extends Model
{
    /** @use HasFactory<SignInFactory> */
    use HasFactory, MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Get the records older than the retention period.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = config()->integer('audit.retention_days.sign_ins');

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
            'successful' => 'boolean',
            'method' => SignInMethod::class,
        ];
    }
}
