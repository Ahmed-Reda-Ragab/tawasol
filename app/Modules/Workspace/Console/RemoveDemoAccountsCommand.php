<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Console;

use App\Models\User;
use App\Modules\Workspace\Actions\PurgeWorkspace;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deletes what DemoSeeder made, a run that stopped half way included: the accounts on
 *
 * @tawasol.test (an address nobody can own), their workspaces with everything in them, and the
 * records their demo payments leave behind. Other accounts are not touched.
 */
#[Signature('demo:remove {--force : Do not ask first}')]
#[Description('Delete the demo accounts with their websites, leads and files')]
class RemoveDemoAccountsCommand extends Command
{
    private const string EMAILS = '%@tawasol.test';

    public function handle(PurgeWorkspace $purge): int
    {
        $emails = User::query()->where('email', 'like', self::EMAILS)->orderBy('id')->pluck('email');

        if ($emails->isEmpty()) {
            $this->info('There are no demo accounts.');

            return self::SUCCESS;
        }

        $this->line($emails->implode(PHP_EOL));

        if (! $this->option('force') && ! $this->confirm("Delete these {$emails->count()} accounts and everything in them?")) {
            return self::FAILURE;
        }

        // Nobody reads mail at these addresses, so the goodbye emails go nowhere.
        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $workspaces = Workspace::withTrashed()->whereIn('owner_id', User::query()->where('email', 'like', self::EMAILS)->select('id'))->get();
        $receipts = DB::table('payments')->whereIn('workspace_id', $workspaces->modelKeys())->whereNotNull('receipt_number')->pluck('receipt_number');

        $workspaces->each(fn (Workspace $workspace) => $purge->handle($workspace));
        DB::table('payment_records')->whereIn('receipt_number', $receipts)->delete();
        User::query()->where('email', 'like', self::EMAILS)->get()->each(fn (User $user) => $user->delete());

        $this->info("Deleted {$emails->count()} demo accounts.");

        return self::SUCCESS;
    }
}
