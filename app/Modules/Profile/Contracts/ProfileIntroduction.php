<?php

declare(strict_types=1);

namespace App\Modules\Profile\Contracts;

use App\Models\User;

/**
 * Writes the profile's introduction, its name and headline, for other modules (the Sites
 * onboarding wizard, P2-12).
 */
interface ProfileIntroduction
{
    /**
     * Saves the name and headline in each given language, opening the workspace's profile
     * first when it has none (named after the owner). Languages not given keep what they
     * had; an empty value in a given language removes that translation.
     *
     * @param  array<string, string|null>  $names  by locale code
     * @param  array<string, string|null>  $headlines  by locale code
     */
    public function introduce(User $owner, array $names, array $headlines): void;
}
