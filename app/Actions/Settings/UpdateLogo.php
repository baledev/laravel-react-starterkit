<?php

namespace App\Actions\Settings;

use App\Support\GeneralSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UpdateLogo
{
    public function __construct(private GeneralSettings $settings) {}

    /**
     * Store the logo on the private attachments disk under a random name and
     * remove the previous one.
     */
    public function handle(UploadedFile $logo): void
    {
        $disk = config()->string('attachments.disk');
        $previous = $this->settings->logoPath();
        $extension = $logo->guessExtension() ?? 'png';

        $path = (string) $logo->storeAs('branding', Str::uuid()->toString().'.'.$extension, $disk);

        $this->settings->set(['logo_path' => $path]);

        if ($previous !== null) {
            Storage::disk($disk)->delete($previous);
        }
    }
}
