<?php

namespace App\Http\Requests;

class NotificationIndexRequest extends DataTableRequest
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
        return ['status' => ['unread', 'read']];
    }
}
