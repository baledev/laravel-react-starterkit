<?php

namespace App\Console\Commands;

use App\Enums\Permission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('permissions:types')]
#[Description('Generate the TypeScript type of the auth.can props from the Permission enum')]
class GeneratePermissionTypes extends Command
{
    /**
     * Get the contents of the generated file.
     */
    public static function contents(): string
    {
        $lines = [
            '// Generated from app/Enums/Permission.php by `php artisan permissions:types`. Do not edit.',
            'export type Can = {',
            ...array_map(fn (Permission $permission): string => "    {$permission->key()}: boolean;", Permission::cases()),
            '};',
        ];

        return implode("\n", $lines)."\n";
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        File::put(resource_path('js/types/permissions.ts'), self::contents());

        $this->components->info('Generated resources/js/types/permissions.ts.');

        return self::SUCCESS;
    }
}
