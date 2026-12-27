<?php

declare(strict_types=1);

namespace App\Modules\Profile\Policies;

use App\Models\User;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

final class ProfessionalProfilePolicy extends WorkspaceRecordPolicy
{
    public function view(User $user, ProfessionalProfile $profile): Response
    {
        return $this->inCurrentWorkspace($profile);
    }

    public function update(User $user, ProfessionalProfile $profile): Response
    {
        return $this->inCurrentWorkspace($profile);
    }
}
