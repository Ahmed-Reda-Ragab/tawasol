<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\Demo\DemoAccounts;
use Database\Seeders\Demo\DemoDirectory;
use Illuminate\Database\Seeder;

/**
 * Puts the published websites of demo accounts made before the directory existed in it
 * (php artisan db:seed --class=DemoDirectorySeeder). It only adds what is missing, so it can
 * run again, and it never touches a website of another account.
 */
class DemoDirectorySeeder extends Seeder
{
    public function run(CurrentWorkspace $current, DemoDirectory $directory): void
    {
        if (app()->isProduction()) {
            $this->command?->error('APP_ENV is production, where the directory never shows demo websites.');

            return;
        }

        $workspaces = Workspace::query()
            ->whereIn('owner_id', User::query()->where('email', 'like', '%'.DemoAccounts::EMAIL_DOMAIN)->select('id'))
            ->get();
        $added = 0;

        foreach ($workspaces as $workspace) {
            $added += $current->runAs($workspace->toContext(), static function () use ($directory): int {
                $websites = Website::query()
                    ->whereNotNull('published_version_id')
                    ->whereNotIn('id', DirectoryListing::query()->select('website_id'))
                    ->get();

                $websites->each(static fn (Website $website) => $directory->add($website));

                return $websites->count();
            });
        }

        $this->command?->info("Added {$added} demo websites to the directory.");
    }
}
