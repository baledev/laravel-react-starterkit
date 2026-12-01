<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The branding and contact details an administrator edits at /settings/general.
 *
 * Values live in the `settings` table, cached as a whole. The application name falls
 * back to the APP_NAME it was started with, so `app:init` keeps working.
 */
class GeneralSettings
{
    private const CACHE_KEY = 'general-settings';

    private ?string $defaultName = null;

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        try {
            /** @var array<string, string|null> */
            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public function get(string $key): ?string
    {
        $value = $this->all()[$key] ?? null;

        return $value === '' ? null : $value;
    }

    public function appName(): string
    {
        $this->defaultName ??= config()->string('app.name');

        return $this->get('app_name') ?? $this->defaultName;
    }

    public function companyName(): ?string
    {
        return $this->get('company_name');
    }

    public function logoPath(): ?string
    {
        return $this->get('logo_path');
    }

    /**
     * The URL of the logo, which changes with every upload, or null when there is none.
     */
    public function logoUrl(): ?string
    {
        $path = $this->logoPath();

        return $path === null
            ? null
            : route('branding.logo', absolute: false).'?v='.substr(md5($path), 0, 8);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
