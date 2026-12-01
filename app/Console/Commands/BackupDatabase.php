<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\File as HttpFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

#[Signature('db:backup')]
#[Description('Dump the PostgreSQL database to the backup disk and delete expired backups')]
class BackupDatabase extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = config('database.connections.'.config('database.default'));

        if (($connection['driver'] ?? null) !== 'pgsql') {
            $this->components->error('Only PostgreSQL databases can be backed up.');

            return self::FAILURE;
        }

        $disk = Storage::disk(config('backup.disk'));
        $name = config('backup.directory').'/'.$connection['database'].'-'.now()->format('Y-m-d-His').'.dump';
        $temporaryFile = tempnam(sys_get_temp_dir(), 'backup-');

        try {
            $result = Process::env(['PGPASSWORD' => (string) ($connection['password'] ?? '')])
                ->timeout(3600)
                ->run([
                    'pg_dump', '--format=custom', '--no-owner',
                    '--host', (string) $connection['host'],
                    '--port', (string) $connection['port'],
                    '--username', (string) $connection['username'],
                    '--file', $temporaryFile,
                    (string) $connection['database'],
                ]);

            if ($result->failed()) {
                $this->components->error('pg_dump failed: '.trim($result->errorOutput()));

                return self::FAILURE;
            }

            $disk->putFileAs(config('backup.directory'), new HttpFile($temporaryFile), basename($name));
        } finally {
            File::delete($temporaryFile);
        }

        $this->components->info("Backup written to {$name}.");

        $this->pruneExpiredBackups($disk);

        return self::SUCCESS;
    }

    /**
     * Delete backups older than the retention period.
     */
    private function pruneExpiredBackups(Filesystem $disk): void
    {
        $days = (int) config('backup.retention_days');

        if ($days <= 0) {
            return;
        }

        $threshold = now()->subDays($days)->getTimestamp();

        foreach ($disk->files(config('backup.directory')) as $file) {
            if ($disk->lastModified($file) < $threshold) {
                $disk->delete($file);
            }
        }
    }
}
