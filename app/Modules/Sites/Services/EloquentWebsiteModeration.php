<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\DTOs\WebsiteOverview;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reads and suspends websites without the workspace scope (plan §12.5: admin code).
 *
 * Public pages check the status on every request before their cache
 * (PublicSiteController), so a suspension takes effect at once, and lifting it serves
 * the same published version again.
 */
final class EloquentWebsiteModeration implements WebsiteModeration
{
    public function search(?string $term, ?string $status = null, int $perPage = 25): LengthAwarePaginator
    {
        $term = trim((string) $term);
        $address = $this->slugFromAddress($term);
        $status = WebsiteStatus::tryFrom((string) $status);

        return $this->websites()
            ->withTrashed()
            ->when($term !== '', static fn (Builder $query): Builder => $query->where(
                static fn (Builder $matches): Builder => $matches
                    ->whereLike('name', "%{$term}%")
                    ->orWhereLike('slug', "%{$term}%")
                    ->when($address !== null, static fn (Builder $byAddress): Builder => $byAddress->orWhere('slug', $address)),
            ))
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status', $status))
            ->latest()
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Website $website): WebsiteOverview => $this->overview($website));
    }

    public function find(string $websiteId): ?WebsiteOverview
    {
        $website = $this->websites()->withTrashed()->whereKey($websiteId)->first();

        return $website instanceof Website ? $this->overview($website) : null;
    }

    public function findByAddress(string $slug): ?WebsiteOverview
    {
        if (! SiteAddress::isWellFormed($slug)) {
            return null;
        }

        $website = $this->websites()->where('slug', $slug)->first();

        return $website instanceof Website ? $this->overview($website) : null;
    }

    public function statuses(): array
    {
        $statuses = [];

        foreach (WebsiteStatus::cases() as $status) {
            $statuses[$status->value] = $status->label();
        }

        return $statuses;
    }

    public function countWithStatus(string $status): int
    {
        $status = WebsiteStatus::tryFrom($status);

        return $status === null ? 0 : Website::withoutWorkspaceScope()->where('status', $status)->count();
    }

    public function suspend(string $websiteId, string $reason, string $ownerMessage): ?WebsiteOverview
    {
        return DB::transaction(function () use ($websiteId, $reason, $ownerMessage): ?WebsiteOverview {
            $website = Website::withoutWorkspaceScope()->whereKey($websiteId)->lockForUpdate()->first();

            if (! $website instanceof Website) {
                return null;
            }

            $changes = ['suspended_reason' => $reason, 'suspended_message' => $ownerMessage];

            if ($website->status !== WebsiteStatus::Suspended) {
                $changes += [
                    'status' => WebsiteStatus::Suspended,
                    'status_before_suspension' => $website->status,
                    'suspended_at' => now(),
                ];
            }

            $website->forceFill($changes)->save();

            return $this->find($websiteId);
        });
    }

    public function unsuspend(string $websiteId): ?WebsiteOverview
    {
        return DB::transaction(function () use ($websiteId): ?WebsiteOverview {
            $website = Website::withoutWorkspaceScope()->whereKey($websiteId)->lockForUpdate()->first();

            if (! $website instanceof Website) {
                return null;
            }

            if ($website->status === WebsiteStatus::Suspended) {
                $website->forceFill([
                    'status' => $this->statusAfterSuspension($website),
                    'status_before_suspension' => null,
                    'suspended_reason' => null,
                    'suspended_message' => null,
                    'suspended_at' => null,
                ])->save();
            }

            return $this->find($websiteId);
        });
    }

    /**
     * The status it had; without one, unpublished when it was ever published, else draft.
     * It cannot be published again without a version to serve.
     */
    private function statusAfterSuspension(Website $website): WebsiteStatus
    {
        $before = $website->status_before_suspension;
        $hasVersion = $website->published_version_id !== null;

        if ($before === null || $before === WebsiteStatus::Suspended || ($before === WebsiteStatus::Published && ! $hasVersion)) {
            return $hasVersion ? WebsiteStatus::Unpublished : WebsiteStatus::Draft;
        }

        return $before;
    }

    /**
     * Every website, with the number of its published version.
     *
     * @return Builder<Website>
     */
    private function websites(): Builder
    {
        return Website::withoutWorkspaceScope()
            ->select('websites.*')
            ->addSelect(['published_version_number' => WebsiteVersion::withoutWorkspaceScope()
                ->select('number')
                ->whereColumn('website_versions.id', 'websites.published_version_id'),
            ]);
    }

    /**
     * The slug in a host or URL on the sites domain: "https://sara.tawasol.site/en" → "sara".
     */
    private function slugFromAddress(string $term): ?string
    {
        if (! str_contains($term, '.')) {
            return null;
        }

        $host = parse_url(str_contains($term, '://') ? $term : 'http://'.$term, PHP_URL_HOST);
        $suffix = '.'.strtolower((string) config('sites.domain'));

        if (! is_string($host) || ! str_ends_with(strtolower($host), $suffix)) {
            return null;
        }

        $slug = substr(strtolower($host), 0, -strlen($suffix));

        return SiteAddress::isWellFormed($slug) ? $slug : null;
    }

    private function overview(Website $website): WebsiteOverview
    {
        $number = $website->getAttribute('published_version_number');

        return new WebsiteOverview(
            id: $website->id,
            workspaceId: $website->workspace_id,
            name: $website->name,
            slug: $website->slug,
            host: SiteAddress::host($website->slug),
            url: SiteAddress::url($website->slug),
            status: $website->status->value,
            statusLabel: $website->status->label(),
            statusColor: $website->status->color(),
            languages: array_map(static fn ($locale): string => $locale->value, $website->languages()),
            publishedVersion: $number === null ? null : (int) $number,
            publishedAt: $website->published_at === null ? null : CarbonImmutable::instance($website->published_at),
            suspendedReason: $website->suspended_reason,
            suspendedMessage: $website->suspended_message,
            suspendedAt: $website->suspended_at === null ? null : CarbonImmutable::instance($website->suspended_at),
            createdAt: CarbonImmutable::instance($website->created_at ?? now()),
            deletedAt: $website->deleted_at === null ? null : CarbonImmutable::instance($website->deleted_at),
        );
    }
}
