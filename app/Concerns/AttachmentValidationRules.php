<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

trait AttachmentValidationRules
{
    /**
     * Get the rules for a list of uploaded files, sent as the ids that the
     * upload component returned. Only the signed-in user's own uploads that are
     * not attached yet are accepted.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function attachmentRules(string $field = 'attachments', int $max = 10): array
    {
        return [
            $field => ['array', "max:$max"],
            "$field.*" => [
                'integer',
                'distinct',
                Rule::exists('attachments', 'id')
                    ->where('uploaded_by', Auth::id())
                    ->whereNull('attachable_id'),
            ],
        ];
    }
}
