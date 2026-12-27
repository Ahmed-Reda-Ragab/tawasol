<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Models\User;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * The current workspace's profile, created on first use with the owner's name
 * in the workspace's default language. Safe when two requests race to create it.
 */
final class OpenProfile
{
    public function __construct(private readonly CurrentWorkspace $current) {}

    public function handle(User $owner): ProfessionalProfile
    {
        $language = $this->current->require()->defaultLocale->value;

        return ProfessionalProfile::query()->firstOrCreate([], [
            'name' => [$language => $owner->name],
        ]);
    }
}
