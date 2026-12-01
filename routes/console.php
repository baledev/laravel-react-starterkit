<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes records past their retention period, see config/audit.php.
Schedule::command('model:prune')->daily();

// Dumps the database, see config/backup.php.
Schedule::command('db:backup')->dailyAt(config('backup.time'))->timezone(config('app.display_timezone'))->onOneServer();
