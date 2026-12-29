<?php

declare(strict_types=1);

namespace App\Modules\Profile\Providers;

use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\Contracts\ProfileCvs;
use App\Modules\Profile\Contracts\ProfileIntroduction;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Services\EloquentProfileCollections;
use App\Modules\Profile\Services\EloquentProfileCvs;
use App\Modules\Profile\Services\EloquentProfileIntroduction;
use App\Modules\Profile\Services\EloquentProfileReader;
use App\Modules\Profile\Services\ProfileWorkspaceExport;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Profile module: the workspace's professional profile and its lists (experience,
 * education, skills, projects, certifications), shown live by websites (plan §4.3).
 */
class ProfileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProfileReader::class, EloquentProfileReader::class);
        $this->app->singleton(ProfileCollections::class, EloquentProfileCollections::class);
        $this->app->bind(ProfileIntroduction::class, EloquentProfileIntroduction::class);
        $this->app->singleton(ProfileCvs::class, EloquentProfileCvs::class);
        $this->app->tag([ProfileWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'professional_profile' => ProfessionalProfile::class,
            'project' => Project::class,
        ]);
    }
}
