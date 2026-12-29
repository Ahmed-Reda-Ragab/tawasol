<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Models\User;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Events\WebsitePublished;
use App\Modules\Sites\Exceptions\PublishedWebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteNotPublishable;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\PublishChecks;
use App\Modules\Sites\Services\SeoDefaults;
use App\Modules\Sites\Services\SnapshotBuilder;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the draft (plan §5.8, P1-09): runs the pre-publish checks, then writes the
 * next website_versions row with a snapshot of the draft and points the website at it.
 * The public site renders only that snapshot, so later edits to the draft stay off it
 * until the next publish. A suspended website cannot be published by its owner, and a
 * website that is not online yet needs room in the plan's websites.published.max (P4-04);
 * updating a live website always works.
 * WebsitePublished follows the commit.
 */
final class PublishWebsite
{
    public function __construct(
        private readonly PublishChecks $checks,
        private readonly SnapshotBuilder $snapshots,
        private readonly SeoDefaults $seo,
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @throws WebsiteNotPublishable
     * @throws PublishedWebsiteLimitReached
     */
    public function handle(Website $website, User $publisher): WebsiteVersion
    {
        if ($website->status === WebsiteStatus::Suspended) {
            throw WebsiteNotPublishable::suspended();
        }

        if (! $website->isLive() && $this->entitlements->for($this->current->require())->remaining('websites.published.max') === 0) {
            throw PublishedWebsiteLimitReached::create();
        }

        $this->seo->backfill($website);

        $report = $this->checks->run($website, $publisher);

        if (! $report->passes()) {
            throw WebsiteNotPublishable::because($report);
        }

        return DB::transaction(function () use ($website, $publisher): WebsiteVersion {
            $locked = Website::query()->whereKey($website->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === WebsiteStatus::Suspended) {
                throw WebsiteNotPublishable::suspended();
            }

            $snapshot = $this->snapshots->build($locked);

            $version = new WebsiteVersion([
                'number' => (int) WebsiteVersion::query()->where('website_id', $locked->id)->max('number') + 1,
                'snapshot' => $snapshot,
                'content_hash' => $this->snapshots->hash($snapshot),
                'published_by' => $publisher->getKey(),
                'published_at' => now(),
            ]);
            $version->website_id = $locked->id;
            $version->save();

            $locked->forceFill([
                'status' => WebsiteStatus::Published,
                'published_version_id' => $version->id,
                'published_at' => $version->published_at,
            ])->save();

            $website->setRawAttributes($locked->getAttributes(), true);
            $website->setRelation('publishedVersion', $version);

            WebsitePublished::dispatch($locked->id, $locked->workspace_id, $version->number, (int) $publisher->getKey());

            return $version;
        });
    }
}
