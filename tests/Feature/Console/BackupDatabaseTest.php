<?php

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('backups');
    config(['backup.disk' => 'backups', 'backup.retention_days' => 14]);
});

/**
 * Makes the faked pg_dump write a file where the command asked for it.
 */
function fakePgDump(int $exitCode = 0): void
{
    Process::fake(function (PendingProcess $process) use ($exitCode) {
        $command = $process->command;
        file_put_contents($command[array_search('--file', $command) + 1], 'dump');

        return Process::result(exitCode: $exitCode, errorOutput: $exitCode ? 'connection refused' : '');
    });
}

it('stores a dump of the configured database on the backup disk', function () {
    fakePgDump();

    $this->artisan('db:backup')->assertSuccessful();

    $files = Storage::disk('backups')->files('database');

    expect($files)->toHaveCount(1)
        ->and($files[0])->toContain(config('database.connections.pgsql.database'))
        ->and(Storage::disk('backups')->get($files[0]))->toBe('dump');

    Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'pg_dump'
        && in_array(config('database.connections.pgsql.database'), $process->command, true));
});

it('keeps the password out of the command line', function () {
    config(['database.connections.pgsql.password' => 'secret-password']);
    fakePgDump();

    $this->artisan('db:backup')->assertSuccessful();

    Process::assertRan(fn (PendingProcess $process) => ! in_array('secret-password', $process->command, true)
        && $process->environment['PGPASSWORD'] === 'secret-password');
});

it('fails without storing anything when pg_dump fails', function () {
    fakePgDump(exitCode: 1);

    $this->artisan('db:backup')->assertFailed();

    expect(Storage::disk('backups')->files('database'))->toBeEmpty();
});

it('deletes only the backups older than the retention period', function () {
    fakePgDump();

    $disk = Storage::disk('backups');
    $disk->put('database/old.dump', 'old');
    $disk->put('database/recent.dump', 'recent');
    touch($disk->path('database/old.dump'), now()->subDays(15)->getTimestamp());
    touch($disk->path('database/recent.dump'), now()->subDays(13)->getTimestamp());

    $this->artisan('db:backup')->assertSuccessful();

    expect($disk->exists('database/old.dump'))->toBeFalse()
        ->and($disk->exists('database/recent.dump'))->toBeTrue()
        ->and($disk->files('database'))->toHaveCount(2);
});

it('keeps every backup when the retention period is zero', function () {
    config(['backup.retention_days' => 0]);
    fakePgDump();

    $disk = Storage::disk('backups');
    $disk->put('database/old.dump', 'old');
    touch($disk->path('database/old.dump'), now()->subYear()->getTimestamp());

    $this->artisan('db:backup')->assertSuccessful();

    expect($disk->exists('database/old.dump'))->toBeTrue();
});

it('refuses a database that is not PostgreSQL', function () {
    config(['database.default' => 'other', 'database.connections.other' => ['driver' => 'mysql']]);
    Process::fake();

    try {
        $this->artisan('db:backup')->assertFailed();
    } finally {
        config(['database.default' => 'pgsql']);
    }

    Process::assertNothingRan();
});
