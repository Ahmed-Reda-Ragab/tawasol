<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Operations\ServerChecks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Says whether this server is ready for Tawasol (ServerChecks): run it on a new server and
 * after changing its settings. Fails when a check fails; warnings do not.
 */
#[Signature('app:check-server')]
#[Description('Check that this server and its settings are ready for production')]
class CheckServerCommand extends Command
{
    public function handle(ServerChecks $checks): int
    {
        $results = $checks->run();

        $this->table(['Check', 'Result', 'Note'], array_map(static fn (array $check): array => [$check['name'], strtoupper($check['status']), $check['note']], $results));

        $failed = count(array_filter($results, static fn (array $check): bool => $check['status'] === 'fail'));
        $warned = count(array_filter($results, static fn (array $check): bool => $check['status'] === 'warn'));

        if ($failed > 0) {
            $this->error(sprintf('Not ready: %d check(s) failed, %d warning(s).', $failed, $warned));

            return self::FAILURE;
        }

        $this->info(sprintf('Ready, with %d warning(s).', $warned));

        return self::SUCCESS;
    }
}
