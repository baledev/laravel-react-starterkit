<?php

namespace Tests\Fixtures;

use App\Concerns\AttachmentValidationRules;

class AttachmentRules
{
    use AttachmentValidationRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->attachmentRules();
    }
}
