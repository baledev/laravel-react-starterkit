<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    /**
     * Show a profile photo to signed-in users. The file name changes with every
     * upload, so the response may be cached by the browser.
     */
    public function __invoke(User $user): StreamedResponse
    {
        $disk = Storage::disk(config()->string('attachments.disk'));

        abort_if($user->avatar_path === null || ! $disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
