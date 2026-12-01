<?php

namespace App\Http\Requests\Admin;

use App\Enums\AuditEvent;
use App\Http\Requests\DataTableRequest;

class AuditLogIndexRequest extends DataTableRequest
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
            'event' => array_column(AuditEvent::cases(), 'value'),
        ];
    }
}
