<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Invitations\ActivateAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ActivationController extends Controller
{
    /**
     * Show the page where an invited user chooses a password.
     */
    public function show(Request $request, string $token): Response
    {
        $user = User::query()->activatableWith($token)->first();

        $response = Inertia::render('auth/activate-account', [
            'token' => $token,
            'account' => $user?->only(['name', 'email']),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ])->toResponse($request);

        // Keep the token out of the Referer header of requests to other sites.
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }

    /**
     * Activate the account with the chosen password.
     */
    public function store(ActivateAccountRequest $request, ActivateAccount $activateAccount, string $token): RedirectResponse
    {
        $user = $activateAccount->handle($token, $request->string('password')->toString());

        if ($user === null) {
            throw ValidationException::withMessages([
                'token' => __('This activation link is invalid or has expired. Ask your administrator for a new one.'),
            ]);
        }

        return to_route('login')->with('status', __('Your account is active. You can now log in.'));
    }
}
