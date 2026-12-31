<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Demo\DemoAccounts;
use Database\Seeders\Demo\DemoRun;
use Database\Seeders\Demo\Personas\Professionals;
use Illuminate\Database\Seeder;

/**
 * Adds the professionals "Request a quote" needs to a demo made before they existed
 * (php artisan db:seed --class=DemoProfessionalsSeeder), signing in with the password the demo
 * accounts already have. DemoSeeder makes them itself on a new demo. It only adds the accounts
 * that are missing, then lists every demo website in the directory.
 */
class DemoProfessionalsSeeder extends Seeder
{
    /** How big the demo pictures are drawn, as in DemoSeeder. */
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

        $staff = User::query()->where('email', DemoAccounts::STAFF_EMAIL)->first();
        $first = User::query()->where('email', DemoAccounts::personas()[0]['user']['email'])->first();

        if ($staff === null || $first === null) {
            $this->command?->warn('There are no demo accounts yet. Run this instead: php artisan db:seed --class=DemoSeeder');

            return;
        }

        $existing = User::query()->where('email', 'like', '%'.DemoAccounts::EMAIL_DOMAIN)->pluck('email')->all();
        $personas = array_values(array_filter(
            Professionals::personas(),
            static fn (array $persona): bool => ! in_array($persona['user']['email'], $existing, true),
        ));

        DemoRun::build($personas, $staff, $this->imageSize, function (User $owner) use ($first): void {
            // The stored hash is copied, so nobody has to know or type the password.
            User::query()->whereKey($owner->id)->toBase()->update(['password' => $first->getAuthPassword()]);
            $this->command?->info("  {$owner->email}");
        });

        $this->call(DemoDirectorySeeder::class);
        $this->command?->line('They sign in with the same password as '.$first->email.'.');
    }
}
