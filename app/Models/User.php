<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $activation_token SHA-256 hash of the token in the activation link
 * @property Carbon|null $token_expires_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'activation_token', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Hash an activation token the way it is stored in the database.
     */
    public static function hashActivationToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Get the activation state of the account.
     *
     * @return 'active'|'pending'|'expired'
     */
    public function activationStatus(): string
    {
        if ($this->is_active) {
            return 'active';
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
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
