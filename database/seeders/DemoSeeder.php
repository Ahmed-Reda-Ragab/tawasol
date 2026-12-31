<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use Database\Seeders\Demo\DemoAccounts;
use Database\Seeders\Demo\DemoRun;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts to try and show Tawasol with (php artisan db:seed --class=DemoSeeder): a
 * freelancer, a consultant, a photographer, a developer's CV, an IT company, a doctor, a lawyer
 * and an accountant, each with a full profile, published websites on every theme and section
 * type, and weeks of leads, appointments, notes and visits; seven shorter ones so quotes can be
 * requested from the directory; plus a staff account for the admin area. The accounts and their
 * addresses are listed when it finishes.
 *
 * It refuses to run in production, and runs once: it stops if the demo staff account exists.
 * php artisan demo:remove deletes the accounts again, a run that stopped half way included.
 * php artisan db:seed --class=DemoSeeder to start over.
 */
class DemoSeeder extends Seeder
{
    /** How big the demo pictures are drawn: 1 for their real sizes, less for a quicker run in tests. */
    public float $imageSize = 1.0;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('The demo accounts are for development and demo machines only.');

            return;
        }

        $missing = DemoRun::missingExtensions();

        if ($missing !== []) {
            $this->command?->error('Turn on these PHP extensions first, for the command line too: '.implode(', ', $missing));

            return;
        }

        if (User::query()->where('email', DemoAccounts::STAFF_EMAIL)->exists()) {
            $this->command?->warn('The demo accounts are already there. To start over: php artisan demo:remove, then run this again.');

            return;
        }

        $this->call(BillingPlansSeeder::class);

        DemoRun::build(DemoAccounts::personas(), $this->staff(), $this->imageSize, function (User $owner): void {
            $this->command?->info("  {$owner->email}");
        });

        $this->report();
    }

    /**
     * Tawasol staff with their own workspace, as sign-up would give them one.
     */
    private function staff(): User
    {
        return DB::transaction(function (): User {
            $staff = new User([
                'name' => 'Tawasol Admin',
                'email' => DemoAccounts::STAFF_EMAIL,
                'password' => Hash::make(DemoAccounts::password()),
                'locale' => 'ar',
            ]);
            $staff->forceFill([
                'is_staff' => true,
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
                'terms_version' => (string) config('legal.version'),
            ])->save();

            app(ProvisionsWorkspaces::class)->provisionFor($staff, 'Tawasol');

            return $staff;
        });
    }

    /**
     * Every demo account with its websites' public addresses.
     */
    private function report(): void
    {
        $rows = User::query()->where('email', 'like', '%'.DemoAccounts::EMAIL_DOMAIN)->orderBy('id')->get()->map(function (User $user): array {
            $sites = Website::withoutWorkspaceScope()
                ->whereIn('workspace_id', Workspace::query()->where('owner_id', $user->id)->select('id'))
                ->orderBy('created_at')
                ->get()
                ->map(fn (Website $website): string => $website->published_version_id !== null ? SiteAddress::url($website->slug) : "{$website->slug} (draft)")
                ->implode(', ');

            return [$user->email, $user->is_staff ? 'staff' : $user->name, $sites];
        });

        $this->command?->table(['Email', 'Account', 'Websites'], $rows->all());
        $this->command?->line('Password for every account: '.DemoAccounts::password());
    }
}
