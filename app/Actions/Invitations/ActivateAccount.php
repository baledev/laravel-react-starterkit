<?php

namespace App\Actions\Invitations;

use App\Actions\Audit\RecordAuditLog;
use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\User;
use App\Notifications\AccountActivated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ActivateAccount
{
    public function __construct(private RecordAuditLog $recordAuditLog) {}

    /**
     * Activate the account that owns the token and consume the token.
     *
     * Returns null when the token is unknown, already used or expired.
     */
    public function handle(string $token, string $password): ?User
    {
        return DB::transaction(function () use ($token, $password): ?User {
            // The row lock stops two simultaneous submits from using the same token.
            $user = User::query()->activatableWith($token)->lockForUpdate()->first();

            $user?->forceFill([
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
                'activation_token' => null,
                'token_expires_at' => null,
            ])->save();

            if ($user !== null) {
                // Nobody is signed in yet: the owner of the link is the actor.
                $this->recordAuditLog->handle(AuditEvent::UserActivated, $user, actor: $user);

                Notification::send($this->administrators($user), new AccountActivated($user));
            }

            return $user;
        });
    }

    /**
     * Get the other active accounts that may manage users, whether through a role or directly.
     * Queried by name, so that it works before the permission has been seeded.
     *
     * @return Collection<int, User>
     */
    private function administrators(User $activated): Collection
    {
        $name = fn (Builder $query) => $query->where('name', Permission::ManageUsers->value);

        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($activated->id)
            ->where(fn (Builder $query) => $query
                ->whereHas('roles.permissions', $name)
                ->orWhereHas('permissions', $name))
            ->get();
    }
}
