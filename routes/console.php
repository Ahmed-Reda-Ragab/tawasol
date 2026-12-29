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
