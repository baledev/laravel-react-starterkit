<?php

namespace App\Providers;

use App\Support\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureErrorPages();
        $this->configureApplicationName();
    }

    /**
     * Use the application name from the general settings wherever config('app.name')
     * is read: the page title, the web manifest and mail.
     */
    protected function configureApplicationName(): void
    {
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            return;
        }

        config(['app.name' => $this->app->make(GeneralSettings::class)->appName()]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Show errors as pages of the application. Responses to JSON requests are left as they are.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ExceptionResponse|RedirectResponse|null {
            if ($response->response instanceof JsonResponse) {
                return null;
            }

            // An expired session often fails the CSRF check first and the authentication check
            // on the way back, so flash data has to survive the redirect to the login page.
            if ($response->exception instanceof AuthenticationException && $response->request->hasSession()) {
                $response->request->session()->reflash();
            }

            $status = $response->statusCode();

            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'warning', 'message' => __('The page expired. Please try again.')]);

                // 303 makes the browser follow with a GET, also after a PUT or DELETE.
                return back(303);
            }

            // In debug mode a server error keeps the detailed exception page.
            if (! in_array($status, [403, 404, 500, 503], true) || ($status === 500 && config('app.debug'))) {
                return null;
            }

            return $response->render('error', ['status' => $status]);
        });
    }
}
