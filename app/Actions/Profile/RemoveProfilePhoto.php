<?php

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class RemoveProfilePhoto
{
    public function handle(User $user): void
    {
        $previous = $user->avatar_path;

        if ($previous === null) {
            return;
        }

        $user->forceFill(['avatar_path' => null])->save();

        Storage::disk(config()->string('attachments.disk'))->delete($previous);
    }
}
