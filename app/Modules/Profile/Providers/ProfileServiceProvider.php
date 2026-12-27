<?php

declare(strict_types=1);

namespace App\Modules\Profile\Providers;

use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Services\EloquentProfileReader;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Profile module: the workspace's professional profile and, from Phase 2, its
 * portfolio collections (plan §4.3).
 */
class ProfileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProfileReader::class, EloquentProfileReader::class);
    }

    public function boot(): void
    {
        Relation::morphMap(['professional_profile' => ProfessionalProfile::class]);
    }
}
