<?php

namespace App\Http\Controllers;

use App\Enums\SupportedLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Remember the chosen interface language for a year.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::enum(SupportedLocale::class)],
        ]);

        Cookie::queue('locale', $validated['locale'], 60 * 24 * 365);

        return back();
    }
}
