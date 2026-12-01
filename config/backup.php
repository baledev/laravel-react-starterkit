<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database backups
    |--------------------------------------------------------------------------
    |
    | The scheduled "db:backup" command writes a pg_dump file to this
    | filesystem disk, and deletes backups older than the retention period.
    | Zero, or an empty value, keeps them forever. Point BACKUP_DISK at an
    | off-server disk (such as s3) so a lost server does not take its backups.
    |
    */

    'disk' => env('BACKUP_DISK', 'backups'),

    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),

    'directory' => 'database',

    // Time of day the scheduler runs "db:backup".
    'time' => env('BACKUP_TIME', '02:00'),

];
