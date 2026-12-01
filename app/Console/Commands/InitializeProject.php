<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('app:init {name? : Name of the application} {--package= : Composer package name, defaults to internal/{slug}} {--from-directory : Name the application after its directory} {--license=proprietary : License written to composer.json, such as MIT or proprietary} {--force : Rename a project that was already initialized}')]
#[Description('Rename a new project created from the starter kit')]
class InitializeProject extends Command
{
    /**
     * The Composer package name of a project that has not been initialized yet.
     */
    public const STARTER_PACKAGE = 'baledev/laravel-react-starterkit';

    /**
     * Files that describe the starter kit repository and mean nothing to a project made from it.
     * LICENSE is not listed: the MIT License requires its notice to stay with the starter kit code.
     *
     * @var list<string>
     */
    public const STARTER_FILES = [
        'CHANGELOG.md',
        'CONTRIBUTING.md',
        'CODE_OF_CONDUCT.md',
        'SECURITY.md',
        '.github/ISSUE_TEMPLATE',
        '.github/PULL_REQUEST_TEMPLATE.md',
    ];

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

        // Decided before the package is renamed, and only true for the first initialization.
        $isStarterKit = $this->isStarterKit();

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
        $license = trim((string) $this->option('license'));

        if (preg_match('/^[A-Za-z0-9.+-]+\z/', $license) !== 1) {
            $this->components->error('The license must be an SPDX identifier, such as MIT, or proprietary.');

            return self::FAILURE;
        }

        $this->renameProject($name, $package, $database, $license);

        if ($isStarterKit) {
            $this->removeStarterFiles();
            $this->writeReadme($name);
        }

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
    private function renameProject(string $name, string $package, string $database, string $license): void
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

        $this->replaceInFile('composer.json', [
            '/("license":\s*")[^"]*/' => $license,
        ], limit: 1);
    }

    /**
     * Delete the community files and templates of the starter kit repository.
     */
    private function removeStarterFiles(): void
    {
        foreach (self::STARTER_FILES as $path) {
            File::isDirectory(base_path($path))
                ? File::deleteDirectory(base_path($path))
                : File::delete(base_path($path));
        }
    }

    /**
     * Replace the starter kit README with a short one for the new project.
     */
    private function writeReadme(string $name): void
    {
        File::put(base_path('README.md'), <<<MARKDOWN
        # {$name}

        Built with Laravel, Inertia, React and PostgreSQL.

        ## Setup

        ```bash
        composer install
        composer setup
        php artisan user:create-admin admin@example.com
        ```

        Check the database settings in `.env` first. The last command prints the activation link of the first administrator.

        ## Development

        ```bash
        composer dev        # server, queue worker, logs and Vite
        composer ci:check   # everything CI runs
        ```

        Conventions are described in `CLAUDE.md`.

        ## License

        Code that comes from the [Laravel Starterkit](https://github.com/baledev/laravel-react-starterkit) is released under the MIT License, see [LICENSE](LICENSE).

        MARKDOWN);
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
