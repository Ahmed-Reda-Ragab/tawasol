<?php

declare(strict_types=1);

use App\Console\Commands\BackupRunCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The daily backup (P4-13, config/backup.php); modules schedule their own commands in their providers.
Schedule::command(BackupRunCommand::class)->dailyAt((string) config('backup.daily_at', '02:30'))->withoutOverlapping();

// Shared hosting has no long-running worker, so each minute's run works the queue and stops before
// the next one (QUEUE_WORK_FROM_SCHEDULER). In the background, so the other tasks are not held up.
if (config('queue.work_from_scheduler')) {
    Schedule::command('queue:work --queue=default,media --stop-when-empty --max-time=50 --tries=3')
        ->everyMinute()
        ->withoutOverlapping(10)
        ->runInBackground();
}
