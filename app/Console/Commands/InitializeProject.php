<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('app:init {name? : Name of the application} {--package= : Composer package name, defaults to internal/{slug}} {--from-directory : Name the application after its directory} {--force : Rename a project that was already initialized}')]
#[Description('Rename a new project created from the starter kit')]
class InitializeProject extends Command
{
    /**
     * The Composer package name of a project that has not been initialized yet.
     */
    public const STARTER_PACKAGE = 'baledev/laravel-react-starterkit';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // A fresh clone has no .env file yet, and Laravel then reports production.
        if ($this->laravel->isProduction() && File::exists(base_path('.env'))) {
            $this->components->error('This command cannot run in production.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->isStarterKit()) {
            $this->components->info('This project is already initialized. Use --force to rename it.');

            return self::SUCCESS;
        }

        $name = $this->resolveName();
        $slug = Str::slug($name);
        $package = $this->option('package') ?? "internal/{$slug}";

        $validator = Validator::make(
            ['name' => $name, 'slug' => $slug, 'package' => $package],
            [
                // The name is written into .env, JSON and Markdown files, so quotes, "$" and "\" are not allowed.
                'name' => ['required', 'max:50', 'regex:/^[\p{L}\p{N}][\p{L}\p{N} .&\'()_-]*\z/u'],
                'slug' => ['required'],
                'package' => ['required', 'regex:/^[a-z0-9]([_.-]?[a-z0-9]+)*\/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*\z/'],
            ],
            ['slug.required' => 'The name must contain Latin letters or numbers.'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $database = str_replace('-', '_', $slug);

        $this->renameProject($name, $package, $database);
        $this->refreshLockFile();

        $this->components->info("The project is now named {$name}.");
        $this->components->bulletList([
            'Check the database settings in .env, then run: composer setup',
            "Create the test database: {$database}_testing",
            'Create the first administrator: php artisan user:create-admin {email}',
            'Replace the logo and icons in the public directory',
        ]);

        return self::SUCCESS;
    }

    /**
     * Determine whether the project still carries the starter kit's package name.
     */
    private function isStarterKit(): bool
    {
        return File::json(base_path('composer.json'))['name'] === self::STARTER_PACKAGE;
    }

    /**
     * Get the application name from the argument, the directory or a prompt.
     */
    private function resolveName(): string
    {
        $name = $this->argument('name');
        $directoryName = Str::headline(basename(base_path()));

        if ($name === null && $this->option('from-directory')) {
            $name = $directoryName;
        }

        if ($name === null && $this->input->isInteractive()) {
            $name = $this->ask('Application name', $directoryName);
        }

        return trim((string) $name);
    }

    /**
     * Write the new name into every file that carries the starter kit's name.
     */
    private function renameProject(string $name, string $package, string $database): void
    {
        if (! File::exists(base_path('.env'))) {
            File::copy(base_path('.env.example'), base_path('.env'));
        }

        $environment = [
            '/^(APP_NAME=)[^\r\n]*/m' => "\"{$name}\"",
            '/^(DB_DATABASE=)[^\r\n]*/m' => $database,
        ];

        $this->replaceInFile('.env.example', $environment);
        $this->replaceInFile('.env', $environment);

        $this->replaceInFile('phpunit.xml', [
            '/(<env name="DB_DATABASE" value=")[^"]*/' => "{$database}_testing",
        ]);

        $this->replaceInFile('.github/workflows/tests.yml', [
            '/^(\s*(?:POSTGRES_DB|DB_DATABASE):[ \t]*)[^\r\n]*/m' => "{$database}_testing",
        ]);

        // Only the first match, which is the top-level key.
        $this->replaceInFile('composer.json', [
            '/("name":\s*")[^"]*/' => $package,
            '/("description":\s*")[^"]*/' => $name,
        ], limit: 1);

        $this->replaceInFile('README.md', [
            '/^(# )[^\r\n]*/m' => $name,
        ], limit: 1);
    }

    /**
     * Replace what follows the first capture group of each pattern, keeping the
     * rest of the file as it is. Missing files are skipped.
     *
     * @param  array<non-empty-string, string>  $replacements
     */
    private function replaceInFile(string $path, array $replacements, int $limit = -1): void
    {
        if (! File::exists(base_path($path))) {
            return;
        }

        $contents = File::get(base_path($path));

        foreach ($replacements as $pattern => $value) {
            $contents = (string) preg_replace_callback(
                $pattern,
                fn (array $matches): string => $matches[1].$value,
                $contents,
                $limit,
            );
        }

        File::put(base_path($path), $contents);
    }

    /**
     * The package name is part of the lock file's content hash.
     */
    private function refreshLockFile(): void
    {
        $result = Process::path(base_path())
            ->timeout(120)
            ->run('composer update --lock --no-install --no-scripts --no-interaction');

        if ($result->failed()) {
            $this->components->warn('Could not refresh composer.lock. Run: composer update --lock');
        }
    }
}
