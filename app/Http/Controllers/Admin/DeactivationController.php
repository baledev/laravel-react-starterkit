<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\DeactivateAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeactivationController extends Controller
{
    /**
     * Deactivate an account. Generating a new activation link reactivates it.
     */
    public function store(Request $request, User $user, DeactivateAccount $deactivateAccount): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, __('You cannot deactivate your own account.'));

        $deactivateAccount->handle($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Account deactivated.')]);

        return back();
    }
}
