<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * Email is always available (plan §8.1): the current workspace's owner gets a
 * mail channel the first time there is something to tell them. It has no
 * address of its own, so it follows the owner's account email when it changes.
 * A channel the owner turned off stays off.
 */
final class EnsureOwnerMailChannel
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceOwners $owners,
    ) {}

    public function handle(): ?NotificationChannel
    {
        $owner = $this->owners->ownerOf($this->current->id());

        if ($owner === null) {
            return null;
        }

        return NotificationChannel::query()->firstOrCreate(
            ['user_id' => $owner->getKey(), 'type' => ChannelType::Mail],
            ['address' => null, 'verified_at' => $owner->email_verified_at, 'enabled' => true],
        );
    }
}
