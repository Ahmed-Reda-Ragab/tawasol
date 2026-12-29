<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\Contact;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * A contact's page, tags and notes: every member may open and tag the
 * workspace's contacts and write notes on them; another workspace's contact
 * is not found.
 */
final class ContactPolicy extends WorkspaceRecordPolicy
{
    public function view(User $user, Contact $contact): Response
    {
        return $this->inCurrentWorkspace($contact);
    }

    public function update(User $user, Contact $contact): Response
    {
        return $this->inCurrentWorkspace($contact);
    }
}
