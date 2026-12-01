<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class LastAdministratorException extends Exception implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('At least one active administrator must remain.'));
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
