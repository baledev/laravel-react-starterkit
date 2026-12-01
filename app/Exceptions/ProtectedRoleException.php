<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProtectedRoleException extends Exception implements ShouldntReport
{
    public static function cannotBeRenamedOrDeleted(): self
    {
        return new self(__('The administrator role cannot be renamed or deleted.'));
    }

    public static function cannotLoseAccess(): self
    {
        return new self(__('The administrator role must keep the permissions needed to manage access.'));
    }

    /**
     * Send the user back to where they were, with the reason for the refusal.
     */
    public function render(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $this->getMessage()]);

        return back();
    }
}
