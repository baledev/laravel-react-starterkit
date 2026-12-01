<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\RemoveLogo;
use App\Actions\Settings\UpdateGeneralSettings;
use App\Actions\Settings\UpdateLogo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\GeneralSettingsRequest;
use App\Http\Requests\Settings\LogoRequest;
use App\Support\GeneralSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeneralController extends Controller
{
    public function edit(GeneralSettings $settings): Response
    {
        return Inertia::render('settings/general', [
            'settings' => [
                'app_name' => $settings->appName(),
                'company_name' => $settings->companyName(),
                'tagline' => $settings->get('tagline'),
                'support_email' => $settings->get('support_email'),
                'website_url' => $settings->get('website_url'),
            ],
        ]);
    }

    public function update(GeneralSettingsRequest $request, UpdateGeneralSettings $action): RedirectResponse
    {
        /** @var array<string, string|null> $values */
        $values = $request->validated();

        $action->handle($request->user(), array_map(
            fn (?string $value): ?string => $value === null || trim($value) === '' ? null : trim($value),
            $values,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('General settings updated.')]);

        return back();
    }

    public function updateLogo(LogoRequest $request, UpdateLogo $action): RedirectResponse
    {
        $action->handle($request->file('logo'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Logo updated.')]);

        return back();
    }

    public function destroyLogo(Request $request, RemoveLogo $action): RedirectResponse
    {
        $action->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Logo removed.')]);

        return back();
    }
}
