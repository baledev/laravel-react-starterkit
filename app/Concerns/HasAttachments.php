<?php

namespace App\Concerns;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For a model that owns uploaded files. Files can only be read by someone who
 * may `view` the model, and removed by someone who may `update` it, through the
 * model's policy or gate.
 *
 * Attach files with `App\Actions\Attachments\AttachFiles`.
 */
trait HasAttachments
{
    public static function bootHasAttachments(): void
    {
        static::deleting(function (self $model): void {
            $model->attachments()->each(fn (Attachment $attachment) => $attachment->delete());
        });
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
