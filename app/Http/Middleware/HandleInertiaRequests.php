<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Enums\SupportedLocale;
use App\Support\GeneralSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'companyName' => fn (): ?string => app(GeneralSettings::class)->companyName(),
            'logoUrl' => fn (): ?string => app(GeneralSettings::class)->logoUrl(),
            'auth' => [
                'user' => $request->user()?->withoutRelations(),
                'can' => collect(Permission::cases())->mapWithKeys(fn (Permission $permission): array => [
                    $permission->key() => $request->user()?->can($permission->value) ?? false,
                ]),
            ],
            'unreadNotifications' => fn (): int => $request->user()?->unreadNotifications()->count() ?? 0,
            'locale' => app()->getLocale(),
            'locales' => collect(SupportedLocale::cases())->map(fn (SupportedLocale $locale): array => [
                'value' => $locale->value,
                'label' => $locale->label(),
                'shortLabel' => $locale->shortLabel(),
            ])->all(),
            'timezone' => config('app.display_timezone'),
            'translations' => $this->translations(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The JSON translations of the current locale, shared with react-i18next. English is the key itself.
     *
     * @return array<string, string>
     */
    private function translations(): array
    {
        $path = lang_path(app()->getLocale().'.json');

        if (! is_file($path)) {
            return [];
        }

        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
