<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Actions;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Enums\WorkspaceRole;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\WorkspaceContext;

/**
 * The first workspace speaks the language the user signed up in; Egypt defaults
 * (Africa/Cairo, EGP) come from the table until onboarding asks (P1).
 */
final class ProvisionWorkspace implements ProvisionsWorkspaces
{
    public function provisionFor(User $owner, string $name): WorkspaceContext
    {
        $workspace = new Workspace([
            'name' => $name,
            'default_locale' => Locale::tryFrom((string) $owner->locale)?->value ?? Locale::default()->value,
        ]);
        $workspace->owner()->associate($owner);
        $workspace->save();

        $workspace->members()->create([
            'user_id' => $owner->getKey(),
            'role' => WorkspaceRole::Owner,
        ]);

        $owner->forceFill(['current_workspace_id' => $workspace->id])->save();

        return $workspace->refresh()->toContext();
    }
}
