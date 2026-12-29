<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Listeners;

use App\Models\User;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Events\LeadStatusChanged;
use App\Modules\Sites\Events\WebsiteCreated;
use App\Modules\Sites\Events\WebsitePublished;
use Illuminate\Auth\Events\Registered;

/**
 * Turns other modules' domain events into product events (P1-19). Only ids, keys and
 * numbers are passed on, never a visitor's or an owner's personal data.
 */
final class RecordProductEvents
{
    public function __construct(private readonly ProductEvents $events) {}

    public function handleRegistered(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $this->events->record(ProductEvents::SIGNED_UP, ['locale' => $user->locale], $user->current_workspace_id, $user->id);
    }

    public function handleWebsiteCreated(WebsiteCreated $event): void
    {
        $this->events->record(ProductEvents::WEBSITE_CREATED, [
            'website_id' => $event->websiteId,
            'preset' => $event->presetKey,
            'theme' => $event->templateKey,
            'languages' => implode(',', $event->languages),
        ], $event->workspaceId);
    }

    public function handleWebsitePublished(WebsitePublished $event): void
    {
        $this->events->record(ProductEvents::WEBSITE_PUBLISHED, [
            'website_id' => $event->websiteId,
            'version' => $event->versionNumber,
            'first' => $event->versionNumber === 1,
        ], $event->workspaceId, $event->publishedBy);
    }

    public function handleLeadCreated(LeadCreated $event): void
    {
        $this->events->record(ProductEvents::LEAD_RECEIVED, [
            'lead_id' => $event->leadId,
            'website_id' => $event->websiteId,
            'form_type' => $event->formType,
        ], $event->workspaceId);
    }

    public function handleLeadStatusChanged(LeadStatusChanged $event): void
    {
        $this->events->record(ProductEvents::LEAD_STATUS_CHANGED, [
            'lead_id' => $event->leadId,
            'from' => $event->from,
            'to' => $event->to,
        ], $event->workspaceId, $event->actorId);
    }
}
