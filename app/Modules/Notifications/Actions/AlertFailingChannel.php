<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * Tells the owner when a channel keeps failing (P3-10): once its last
 * FAILURES_IN_A_ROW finished deliveries all failed, channel.failing goes to the
 * workspace's mail channels other than the failing one, at most once a day per
 * channel (the day is the delivery's occurrence). Never fails the code that
 * recorded the failure.
 *
 * System code: called when a delivery fails, before or without its workspace.
 */
final class AlertFailingChannel
{
    public const int FAILURES_IN_A_ROW = 3;

    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly QueueDeliveries $deliveries,
    ) {}

    public function handle(NotificationDelivery $failed): void
    {
        try {
            if (! self::isFailing(self::latestFinished($failed->channel_id))) {
                return;
            }

            $workspace = $this->workspaces->find($failed->workspace_id);

            if ($workspace === null) {
                return;
            }

            $this->current->runAs($workspace, fn (): array => $this->deliveries->handle(
                NotificationEvent::ChannelFailing,
                $failed->channel_id,
                now()->utc()->toDateString(),
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * The channel's last FAILURES_IN_A_ROW sent or failed deliveries, newest first.
     *
     * @return Collection<int, NotificationDelivery>
     */
    public static function latestFinished(string $channelId): Collection
    {
        return NotificationDelivery::withoutWorkspaceScope()
            ->where('channel_id', $channelId)
            ->whereIn('status', [DeliveryStatus::Sent, DeliveryStatus::Failed])
            ->latest('updated_at')
            ->latest('id')
            ->limit(self::FAILURES_IN_A_ROW)
            ->get();
    }

    /**
     * Whether those deliveries are FAILURES_IN_A_ROW failures.
     *
     * @param  Collection<int, NotificationDelivery>  $latest
     */
    public static function isFailing(Collection $latest): bool
    {
        return $latest->count() === self::FAILURES_IN_A_ROW
            && $latest->every(static fn (NotificationDelivery $delivery): bool => $delivery->status === DeliveryStatus::Failed);
    }
}
