<?php

namespace App\Models;

use App\Concerns\ProtectsLastAdministrator;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $avatar_path Path of the profile photo on the attachments disk
 * @property-read string|null $avatar URL of the profile photo
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $activation_token SHA-256 hash of the token in the activation link
 * @property Carbon|null $token_expires_at
 * @property Carbon|null $deactivated_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Appends(['avatar'])]
#[Hidden(['avatar_path', 'password', 'activation_token', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
#[ObservedBy(UserObserver::class)]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, ProtectsLastAdministrator, TwoFactorAuthenticatable;

    /**
     * Hash an activation token the way it is stored in the database.
     */
    public static function hashActivationToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The URL of the profile photo. The file name changes with every upload, so
     * the version in the query keeps browsers from showing an old photo.
     *
     * @return Attribute<non-falsy-string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path === null
            ? null
            : route('users.avatar', $this, absolute: false).'?v='.substr(md5($this->avatar_path), 0, 8));
    }

    /**
     * Get the activation state of the account.
     *
     * @return 'active'|'deactivated'|'pending'|'expired'
     */
    public function activationStatus(): string
    {
        if ($this->is_active) {
            return 'active';
        }

        if ($this->deactivated_at !== null) {
            return 'deactivated';
        }

        return $this->token_expires_at?->isFuture() ? 'pending' : 'expired';
    }

    /**
     * Limit the query to the account that can still be activated with the given token.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function activatableWith(Builder $query, string $token): void
    {
        $query->where('activation_token', self::hashActivationToken($token))
            ->where('token_expires_at', '>', now());
    }

    /**
     * Limit the query to accounts in any of the given activation states.
     * Keep in step with activationStatus().
     *
     * @param  Builder<User>  $query
     * @param  list<string>  $statuses
     */
    #[Scope]
    protected function withActivationStatus(Builder $query, array $statuses): void
    {
        $query->where(function (Builder $query) use ($statuses): void {
            foreach ($statuses as $status) {
                $query->orWhere(function (Builder $query) use ($status): void {
                    match ($status) {
                        'active' => $query->where('is_active', true),
                        'deactivated' => $query->where('is_active', false)->whereNotNull('deactivated_at'),
                        'pending' => $query->where('is_active', false)->whereNull('deactivated_at')->where('token_expires_at', '>', now()),
                        'expired' => $query->where('is_active', false)->whereNull('deactivated_at')->where(fn (Builder $query) => $query
                            ->whereNull('token_expires_at')
                            ->orWhere('token_expires_at', '<=', now())),
                        default => $query->whereRaw('false'),
                    };
                });
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'token_expires_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
