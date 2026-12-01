<?php

namespace App\Http\Controllers;

use App\Support\GeneralSettings;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingLogoController extends Controller
{
    /**
     * Show the logo, also to guests, since the sign-in pages carry it. The URL
     * changes with every upload, so the response may be cached.
     */
    public function __invoke(GeneralSettings $settings): StreamedResponse
    {
        $path = $settings->logoPath();
        $disk = Storage::disk(config()->string('attachments.disk'));

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
