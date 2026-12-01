<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Invitations\GenerateActivationLink;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivationLinkController extends Controller
{
    /**
     * Generate a new activation link, resetting the account's credentials.
     */
    public function store(Request $request, User $user, GenerateActivationLink $generateActivationLink): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, __('You cannot reset your own account.'));

        $link = $generateActivationLink->handle($user);

        Inertia::flash([
            'activationLink' => [
                'name' => $user->name,
                'url' => $link['url'],
                'expiresAt' => $link['expiresAt']->toIso8601String(),
            ],
            'toast' => ['type' => 'success', 'message' => __('Activation link generated.')],
        ]);

        return back();
    }
}
