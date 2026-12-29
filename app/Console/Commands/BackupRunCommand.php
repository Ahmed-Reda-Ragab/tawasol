<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Operations\Backups;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Writes today's backup archive (P4-13, config/backup.php) and deletes the expired ones.
 * The scheduler runs it every day at backup.daily_at (routes/console.php); a failure is
 * reported to the log and ends with a non-zero exit code.
 */
#[Signature('backup:run {--no-files : Back up the database only}')]
#[Description('Write a dated backup archive of the database and the uploaded files, then delete the expired ones')]
class BackupRunCommand extends Command
{
    public function handle(Backups $backups): int
    {
        try {
            $backup = $backups->create(CarbonImmutable::now(), ! $this->option('no-files'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Wrote %s (%s MB) to the "%s" disk%s.',
            $backup['path'],
            number_format($backup['bytes'] / 1_048_576, 1),
            config('backup.disk'),
            $backup['manifest']['encrypted'] ? ', encrypted' : '',
        ));

        $rows = [['database', $backup['manifest']['database']['driver'], number_format($backup['manifest']['database']['bytes'] / 1_048_576, 1).' MB']];

        foreach ($backup['manifest']['files'] as $disk => $summary) {
            $rows[] = ['files: '.$disk, $summary['count'].' files', number_format($summary['bytes'] / 1_048_576, 1).' MB'];
        }

        $this->table(['Part', 'What', 'Size'], $rows);

        foreach ($backups->prune(CarbonImmutable::now()) as $path) {
            $this->line('Deleted the expired '.$path.'.');
        }

        return self::SUCCESS;
    }
}
