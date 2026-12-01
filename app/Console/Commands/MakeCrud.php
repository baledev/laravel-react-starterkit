<?php

namespace App\Console\Commands;

use App\Console\Crud\CrudGenerator;
use App\Console\Crud\CrudResource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use RuntimeException;

#[Signature('make:crud {name : Singular model name, such as PurchaseOrder} {--fields= : Fields as name:type, separated by commas. Types: string, text, integer, decimal, boolean, date. A trailing ? makes a field optional} {--form= : Create and edit in a "sheet" on the index page, or on dedicated "page"s}')]
#[Description('Create a resource with its model, data table, forms, permission and tests')]
class MakeCrud extends Command
{
    /**
     * Resources with more fields than this get dedicated pages unless asked otherwise.
     */
    private const SHEET_FIELD_LIMIT = 5;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('This command cannot run in production.');

            return self::FAILURE;
        }

        try {
            // Checked first, so that no further questions follow an unusable name.
            $name = CrudResource::modelName($this->argument('name'));
            $fields = $this->resolveFields();
            $resource = CrudResource::make($name, $fields, $this->resolveForm($fields));

            $generator = new CrudGenerator($resource);
            $newFiles = $generator->newFiles();
            $changedFiles = $generator->changedFiles();
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ([...$newFiles, ...$changedFiles] as $path => $contents) {
            File::ensureDirectoryExists(dirname(base_path($path)));
            File::put(base_path($path), $contents);
        }

        $this->components->info("Created the {$resource->singularName()} resource.");
        $this->components->bulletList([...array_keys($newFiles), ...array_keys($changedFiles)]);

        $this->finish(array_keys([...$newFiles, ...$changedFiles]));

        $this->components->info('Next steps:');
        $this->components->bulletList([
            'Review the migration, then run: php artisan migrate',
            "Add the {$resource->permission()} permission: php artisan db:seed --class=RolePermissionSeeder",
            'Check the result: composer ci:check',
        ]);

        return self::SUCCESS;
    }

    private function resolveFields(): string
    {
        $fields = $this->option('fields');

        if ($fields === null && $this->input->isInteractive()) {
            $fields = $this->ask('Fields, such as "name:string,price:decimal,notes:text?"', 'name:string');
        }

        return (string) ($fields ?? 'name:string');
    }

    /**
     * @return 'sheet'|'page'
     *
     * @throws InvalidArgumentException
     */
    private function resolveForm(string $fields): string
    {
        $form = $this->option('form');
        $default = count(CrudResource::parseFields($fields)) > self::SHEET_FIELD_LIMIT ? 'page' : 'sheet';

        if ($form === null && $this->input->isInteractive()) {
            $form = $this->choice('Create and edit in a sheet, or on dedicated pages?', ['sheet', 'page'], $default);
        }

        return match ($form ?? $default) {
            'sheet' => 'sheet',
            'page' => 'page',
            default => throw new InvalidArgumentException('The --form option must be "sheet" or "page".'),
        };
    }

    /**
     * Format the written files and generate the route functions the pages import.
     * The formatters run last, since line breaks depend on the length of the names.
     *
     * @param  list<string>  $paths
     */
    private function finish(array $paths): void
    {
        $php = array_filter($paths, fn (string $path): bool => str_ends_with($path, '.php'));
        // The permission types are compared with what permissions:types writes, so they stay as they are.
        $frontend = array_filter($paths, fn (string $path): bool => ! str_ends_with($path, '.php') && ! str_ends_with($path, '/permissions.ts'));
        $artisan = '"'.PHP_BINARY.'"';

        $commands = [
            "{$artisan} vendor/bin/pint ".implode(' ', $php),
            "{$artisan} artisan wayfinder:generate --with-form",
            'pnpm exec vp check --fix '.implode(' ', $frontend),
        ];

        foreach ($commands as $command) {
            $result = Process::path(base_path())->timeout(300)->run($command);

            if ($result->failed()) {
                $this->components->warn("This command failed, so run it yourself: {$command}");
                $this->line(trim($result->output().$result->errorOutput()));
            }
        }
    }
}
