<?php

namespace App\Actions\Attachments;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;

class AttachFiles
{
    /**
     * Attach uploaded files to a record that uses `HasAttachments`. Validate the
     * ids with `AttachmentValidationRules` first, which limits them to the
     * uploader's own files that are still unattached.
     *
     * @param  list<int>  $ids
     */
    public function handle(Model $owner, array $ids): void
    {
        Attachment::query()
            ->whereKey($ids)
            ->whereNull('attachable_id')
            ->get()
            ->each(fn (Attachment $attachment) => $attachment->attachable()->associate($owner)->save());
    }
}
