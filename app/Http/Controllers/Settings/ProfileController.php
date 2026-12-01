<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profile\RemoveProfilePhoto;
use App\Actions\Profile\UpdateProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfilePhotoRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/profile', [
            'canDeleteAccount' => config()->boolean('account.self_deletion'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Replace the user's profile photo.
     */
    public function updatePhoto(ProfilePhotoRequest $request, UpdateProfilePhoto $updateProfilePhoto): RedirectResponse
    {
        $updateProfilePhoto->handle($request->user(), $request->file('photo'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile photo updated.')]);

        return back();
    }

    /**
     * Remove the user's profile photo.
     */
    public function destroyPhoto(Request $request, RemoveProfilePhoto $removeProfilePhoto): RedirectResponse
    {
        $removeProfilePhoto->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile photo removed.')]);

        return back();
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Deleting comes first, so a refused deletion leaves the user signed in.
        $user->delete();

        // Auth::logout() would save the deleted user again to renew its remember token.
        Auth::logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
