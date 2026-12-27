<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The only way to make someone Tawasol staff (admin area access, P0-14).
 * Staff still need two-step verification before the admin area opens.
 */
#[Signature('staff:grant {email : The account\'s email address} {--revoke : Take staff access away instead}')]
#[Description('Give an account access to the admin area, or take it away')]
class GrantStaffAccessCommand extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("No account uses {$email}.");

            return self::FAILURE;
        }

        $isStaff = ! $this->option('revoke');
        $user->forceFill(['is_staff' => $isStaff])->save();

        $this->info($isStaff
            ? "{$user->email} is now staff. They must turn on two-step verification before the admin area opens."
            : "{$user->email} is no longer staff.");

        return self::SUCCESS;
    }
}
