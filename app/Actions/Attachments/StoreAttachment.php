<?php

namespace App\Actions\Attachments;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreAttachment
{
    /**
     * Put an uploaded file on private storage under a random name, so that the
     * name the user chose never decides where it lands.
     */
    public function handle(UploadedFile $file, User $uploader): Attachment
    {
        $disk = config()->string('attachments.disk');
        $extension = Str::lower($file->getClientOriginalExtension());
        $name = Str::uuid()->toString().($extension !== '' ? ".{$extension}" : '');

        return Attachment::create([
            'uploaded_by' => $uploader->id,
            'disk' => $disk,
            'path' => (string) $file->storeAs('attachments/'.now()->format('Y/m'), $name, $disk),
            'name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => (int) $file->getSize(),
        ]);
    }
}
