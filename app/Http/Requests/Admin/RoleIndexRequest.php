<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\DataTableRequest;

class RoleIndexRequest extends DataTableRequest
{
    protected function sortableColumns(): array
    {
        return ['name', 'users_count'];
    }
}
