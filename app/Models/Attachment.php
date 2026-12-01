<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * A file on private storage. Read it through `AttachmentController`, never by URL.
 *
 * @property int $id
 * @property string|null $attachable_type
 * @property int|null $attachable_id
 * @property int|null $uploaded_by
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|null $attachable
 */
#[Fillable(['uploaded_by', 'disk', 'path', 'name', 'mime_type', 'size'])]
class Attachment extends Model
{
    use Prunable;

    /**
     * Delete the file together with its record.
     */
    protected static function booted(): void
    {
        static::deleted(function (self $attachment): void {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Whether the user may read or remove the file.
     *
     * Once attached, whoever may view (or update) the owning record may read
     * (or remove) its files, through that record's own authorization. Until
     * then only the uploader can reach it.
     */
    public function isAccessibleBy(User $user, string $ability = 'view'): bool
    {
        if ($this->attachable === null) {
            return $this->uploaded_by === $user->id;
        }

        return Gate::forUser($user)->allows($ability, $this->attachable);
    }

    /**
     * Get the uploads whose form was never saved.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereNull('attachable_id')
            ->where('created_at', '<', now()->subHours(config()->integer('attachments.unattached_ttl_hours')));
    }
}
