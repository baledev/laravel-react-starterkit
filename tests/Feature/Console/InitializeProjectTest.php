<?php

use App\Console\Commands\InitializeProject;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

$files = ['.env.example', '.github/workflows/tests.yml', 'composer.json', 'phpunit.xml', 'README.md'];

/**
 * The command rewrites project files, so it runs against copies of the real ones
 * in a temporary project directory.
 */
beforeEach(function () use ($files) {
    Process::fake();

    $this->originalBasePath = base_path();
    $this->temporaryPath = sys_get_temp_dir().'/starterkit-'.bin2hex(random_bytes(6));
    $this->projectPath = $this->temporaryPath.'/gudang-pusat';

    foreach ($files as $file) {
        File::ensureDirectoryExists(dirname("{$this->projectPath}/{$file}"));
        File::copy(base_path($file), "{$this->projectPath}/{$file}");
    }

    // A project made from the starter kit no longer has this name, so put it back.
    File::put("{$this->projectPath}/composer.json", preg_replace(
        '/("name":\s*")[^"]*/',
        '${1}'.InitializeProject::STARTER_PACKAGE,
        File::get("{$this->projectPath}/composer.json"),
        1,
    ));

    app()->setBasePath($this->projectPath);
});

afterEach(function () {
    app()->setBasePath($this->originalBasePath);
    File::deleteDirectory($this->temporaryPath);
});

function projectFile(string $path): string
{
    return File::get(base_path($path));
}

it('renames every file that carries the project name', function () {
    $this->artisan('app:init', ['name' => 'Gudang & Toko'])->assertSuccessful();

    expect(projectFile('.env.example'))->toContain('APP_NAME="Gudang & Toko"', 'DB_DATABASE=gudang_toko', 'MAIL_FROM_NAME="${APP_NAME}"')
        ->and(projectFile('.env'))->toContain('APP_NAME="Gudang & Toko"', 'DB_DATABASE=gudang_toko')
        ->and(projectFile('phpunit.xml'))->toContain('<env name="DB_DATABASE" value="gudang_toko_testing"/>')
        ->and(projectFile('.github/workflows/tests.yml'))->toContain('POSTGRES_DB: gudang_toko_testing', 'DB_DATABASE: gudang_toko_testing')
        ->and(File::json(base_path('composer.json')))->toMatchArray(['name' => 'internal/gudang-toko', 'description' => 'Gudang & Toko'])
        ->and(projectFile('README.md'))->toStartWith('# Gudang & Toko');

    Process::assertRan(fn (PendingProcess $process): bool => str_starts_with($process->command, 'composer update --lock'));
});

it('keeps the other settings of an existing environment file', function () {
    File::put(base_path('.env'), "APP_NAME=Old\nAPP_KEY=base64:secret\nDB_DATABASE=old\nDB_PASSWORD=secret\n");

    $this->artisan('app:init', ['name' => 'Gudang'])->assertSuccessful();

    expect(projectFile('.env'))->toBe("APP_NAME=\"Gudang\"\nAPP_KEY=base64:secret\nDB_DATABASE=gudang\nDB_PASSWORD=secret\n");
});

it('uses the given package name', function () {
    $this->artisan('app:init', ['name' => 'Gudang', '--package' => 'acme/warehouse'])->assertSuccessful();

    expect(File::json(base_path('composer.json'))['name'])->toBe('acme/warehouse');
});

it('names the project after its directory', function () {
    $this->artisan('app:init', ['--from-directory' => true])->assertSuccessful();

    expect(projectFile('.env'))->toContain('APP_NAME="Gudang Pusat"', 'DB_DATABASE=gudang_pusat');
});

it('asks for the name, suggesting the directory name', function () {
    $this->artisan('app:init')
        ->expectsQuestion('Application name', 'Kasir')
        ->assertSuccessful();

    expect(projectFile('.env'))->toContain('APP_NAME="Kasir"');
});

it('changes nothing when the input is invalid', function (array $arguments) {
    $composer = projectFile('composer.json');

    $this->artisan('app:init', $arguments)->assertFailed();

    expect(projectFile('composer.json'))->toBe($composer)
        ->and(base_path('.env'))->not->toBeFile();

    Process::assertNothingRan();
})->with([
    'no name without a prompt' => [['--no-interaction' => true]],
    'quote in the name' => [['name' => 'Gudang "Pusat"']],
    'variable in the name' => [['name' => 'Gudang ${APP_KEY}']],
    'name without Latin characters' => [['name' => '倉庫']],
    'name that is too long' => [['name' => str_repeat('a', 51)]],
    'invalid package name' => [['name' => 'Gudang', '--package' => 'Gudang']],
]);

it('leaves an initialized project alone unless forced', function () {
    $this->artisan('app:init', ['name' => 'Gudang'])->assertSuccessful();
    $this->artisan('app:init', ['name' => 'Kasir'])->assertSuccessful();

    expect(projectFile('.env'))->toContain('APP_NAME="Gudang"');

    $this->artisan('app:init', ['name' => 'Kasir', '--force' => true])->assertSuccessful();

    expect(projectFile('.env'))->toContain('APP_NAME="Kasir"', 'DB_DATABASE=kasir');
});

it('refuses to run in production', function () {
    app()->detectEnvironment(fn (): string => 'production');
    File::put(base_path('.env'), "APP_ENV=production\n");

    $this->artisan('app:init', ['name' => 'Gudang'])->assertFailed();

    expect(projectFile('.env'))->toBe("APP_ENV=production\n");
});

it('runs on a fresh clone, where the missing environment file means production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('app:init', ['name' => 'Gudang'])->assertSuccessful();

    expect(projectFile('.env'))->toContain('APP_NAME="Gudang"');
});

it('still succeeds when the lock file cannot be refreshed', function () {
    Process::fake(fn () => Process::result(exitCode: 1));

    $this->artisan('app:init', ['name' => 'Gudang'])
        ->expectsOutputToContain('composer update --lock')
        ->assertSuccessful();
});
