<?php

namespace App\Http\Requests\Admin;

use App\Models\User;

/**
 * An account is edited with the same fields and rules it is created with.
 */
class UpdateUserRequest extends StoreUserRequest
{
    protected function ignoredUserId(): ?int
    {
        $user = $this->route('user');

        return $user instanceof User ? $user->id : null;
    }
}
