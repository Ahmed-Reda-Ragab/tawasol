<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\Appointment;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Appointment requests (P3-16): every member may list, open and decide on the workspace's
 * appointments; another workspace's appointment is not found.
 */
final class AppointmentPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Appointment $appointment): Response
    {
        return $this->inCurrentWorkspace($appointment);
    }

    public function update(User $user, Appointment $appointment): Response
    {
        return $this->inCurrentWorkspace($appointment);
    }
}
