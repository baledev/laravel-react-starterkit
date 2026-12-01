<?php

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UpdateProfilePhoto
{
    /**
     * Store the photo on the private attachments disk under a random name and
     * remove the previous one. The file extension comes from the content.
     */
    public function handle(User $user, UploadedFile $photo): void
    {
        $disk = config()->string('attachments.disk');
        $previous = $user->avatar_path;
        $extension = $photo->guessExtension() ?? 'png';

        $path = (string) $photo->storeAs('avatars', Str::uuid()->toString().'.'.$extension, $disk);

        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous !== null) {
            Storage::disk($disk)->delete($previous);
        }
    }
}
