<?php

namespace App\Actions\Settings;

use App\Support\GeneralSettings;
use Illuminate\Support\Facades\Storage;

class RemoveLogo
{
    public function __construct(private GeneralSettings $settings) {}

    public function handle(): void
    {
        $previous = $this->settings->logoPath();

        $this->settings->set(['logo_path' => null]);

        if ($previous !== null) {
            Storage::disk(config()->string('attachments.disk'))->delete($previous);
        }
    }
}
