<?php

namespace App\Http\Requests\Admin;

use App\Enums\SignInMethod;
use App\Http\Requests\DataTableRequest;

class SignInIndexRequest extends DataTableRequest
{
    protected function sortableColumns(): array
    {
        return ['created_at'];
    }

    protected function defaultDirection(): string
    {
        return 'desc';
    }

    protected function filterOptions(): array
    {
        return [
            'result' => ['successful', 'failed'],
            'method' => array_column(SignInMethod::cases(), 'value'),
        ];
    }
}
