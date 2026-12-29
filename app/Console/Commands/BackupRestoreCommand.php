<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Operations\Backups;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Checks a backup archive (--dry-run) or restores it (P4-13). The archive is the newest on
 * the backup disk unless one is named. A restore replaces the whole database and writes
 * every file of the archive back to its disk, so put the app in maintenance mode first
 * (docks-plan/ops/runbook.md). Nothing is restored from an archive that fails its checks.
 */
#[Signature('backup:restore
    {archive? : The archive\'s file name in the backup folder; the newest when left out}
    {--dry-run : Only check the archive and report what it holds}
    {--no-files : Restore the database only}
    {--force : Restore without asking for confirmation}')]
#[Description('Check a backup archive, or restore the database and files from it')]
class BackupRestoreCommand extends Command
{
    public function handle(Backups $backups): int
    {
        try {
            $path = $backups->resolve(is_string($this->argument('archive')) ? $this->argument('archive') : null);
            $report = $backups->inspect($path);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Archive: '.$path);
        $this->table(['Check', 'Result', 'Detail'], array_map(
            static fn (array $check): array => [$check['check'], $check['ok'] ? 'ok' : 'FAILED', $check['detail']],
            $report['checks'],
        ));

        if (! $report['ok']) {
            $this->error('The archive did not pass its checks; nothing was restored.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run: the archive can be restored. Nothing was changed.');

            return self::SUCCESS;
        }

        $connection = config('backup.connection') ?: config('database.default');
        $question = 'This replaces the whole "'.$connection.'" database'.($this->option('no-files') ? '' : ' and writes the archive\'s files back to their disks').'. Continue?';

        if (! $this->option('force') && ! $this->confirm($question, false)) {
            $this->warn('Nothing was restored.');

            return self::FAILURE;
        }

        try {
            $restored = $backups->restore($path, ! $this->option('no-files'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The restore failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Restored the database into '.$restored['database'].'.');

        foreach ($restored['files'] as $disk => $count) {
            $this->line('Wrote '.$count.' files back to the "'.$disk.'" disk.');
        }

        return self::SUCCESS;
    }
}
