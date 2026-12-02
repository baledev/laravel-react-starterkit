<?php

namespace Tests\Fixtures;

use App\Concerns\HasAttachments;
use App\Models\User;

/**
 * A user stands in for the record that owns files, since none of the
 * application's models does yet.
 *
 * Classes live here and not in test files: the Laravel installer runs Pest's
 * Drift over every *Test.php file, which would rewrite them.
 */
class AttachmentOwner extends User
{
    use HasAttachments;

    protected $table = 'users';
}
