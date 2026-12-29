<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Exceptions\Tenancy\WorkspaceMismatch;
use App\Modules\Crm\Contracts\ContactIntents;
use App\Modules\Crm\DTOs\ContactIntent;
use App\Modules\Crm\Models\ContactIntentEvent;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use InvalidArgumentException;

/**
 * Stores contact intents as contact_intent_events (P1-44), inside the intent's workspace.
 * A value that is not a SHA-256 hex digest is not kept as the IP hash.
 */
final class ContactIntentLog implements ContactIntents
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    public function record(ContactIntent $intent): void
    {
        $current = $this->current->get();

        if ($current !== null && $current->id !== $intent->workspaceId) {
            throw new WorkspaceMismatch('Cannot record a contact intent for a workspace other than the current one.');
        }

        $workspace = $current
            ?? $this->workspaces->find($intent->workspaceId)
            ?? throw new InvalidArgumentException("Workspace [{$intent->workspaceId}] does not exist.");

        $this->current->runAs($workspace, static fn (): ContactIntentEvent => ContactIntentEvent::query()->create([
            'website_id' => $intent->websiteId,
            'section_id' => $intent->sectionId,
            'kind' => $intent->kind,
            'locale' => TextInput::clip($intent->locale, 5) ?? '',
            'ip_hash' => $intent->ipHash !== null && preg_match('/\A[0-9a-f]{64}\z/', $intent->ipHash) === 1 ? $intent->ipHash : null,
        ]));
    }
}
