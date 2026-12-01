<?php

namespace App\Http\Middleware;

use App\Enums\SupportedLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Use the language chosen in the switcher, falling back to APP_LOCALE.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookie = $request->cookie('locale');
        $locale = is_string($cookie) ? SupportedLocale::tryFrom($cookie) : null;

        if ($locale !== null) {
            App::setLocale($locale->value);
        }

        Carbon::setLocale(App::getLocale());

        return $next($request);
    }
}
