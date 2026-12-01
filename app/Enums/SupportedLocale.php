<?php

namespace App\Enums;

/**
 * Languages the interface is translated into.
 */
enum SupportedLocale: string
{
    case English = 'en';
    case Indonesian = 'id';

    /**
     * Shown in the language switcher, always in the language itself.
     */
    public function label(): string
    {
        return match ($this) {
            self::English => 'English (US)',
            self::Indonesian => 'Bahasa Indonesia (ID)',
        };
    }

    /**
     * Short code for the switcher button.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::English => 'US',
            self::Indonesian => 'ID',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
