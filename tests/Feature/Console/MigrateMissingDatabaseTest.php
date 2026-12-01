<?php

use Illuminate\Support\Facades\DB;

/**
 * A new deployment starts without a database: `migrate --force` must create it
 * and run every migration, as `composer setup` and the Compose "migrate" service rely on.
 */
it('creates a database that does not exist yet and migrates it', function () {
    $name = 'starterkit_missing_'.bin2hex(random_bytes(4));

    config(['database.connections.missing' => [
        ...config('database.connections.pgsql'),
        'database' => $name,
    ]]);

    // The default connection is inside the test's transaction, where a database cannot be dropped.
    config(['database.connections.maintenance' => [
        ...config('database.connections.pgsql'),
        'database' => 'postgres',
    ]]);

    $databaseExists = fn (): bool => DB::connection('maintenance')
        ->scalar('select count(*) from pg_database where datname = ?', [$name]) > 0;

    expect($databaseExists())->toBeFalse();

    try {
        $this->artisan('migrate', ['--database' => 'missing', '--force' => true])->assertSuccessful();

        expect($databaseExists())->toBeTrue()
            ->and(DB::connection('missing')->getSchemaBuilder()->hasTable('users'))->toBeTrue()
            ->and(DB::connection('missing')->getSchemaBuilder()->hasTable('audit_logs'))->toBeTrue();
    } finally {
        DB::purge('missing');
        DB::connection('maintenance')->statement('drop database if exists "'.$name.'" with (force)');
    }
});
