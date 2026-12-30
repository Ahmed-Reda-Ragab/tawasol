<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\LiveWebsites;
use App\Modules\Sites\DTOs\LiveWebsite;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Workspace\Contracts\ContentVersions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class EloquentLiveWebsites implements LiveWebsites
{
    public function __construct(
        private readonly PublicSites $sites,
        private readonly ContentVersions $contentVersions,
    ) {}

    public function liveAmong(array $websiteIds): array
    {
        $live = [];

        foreach (array_chunk($websiteIds, 1000) as $ids) {
            foreach ($this->online($this->published()->whereIn('id', $ids)->get(['id', 'workspace_id'])) as $website) {
                $live[$website->id] = true;
            }
        }

        return array_values(array_filter($websiteIds, static fn (string $id): bool => isset($live[$id])));
    }

    public function get(array $websiteIds): array
    {
        $websites = [];

        foreach ($this->online($this->withVersion()->whereIn('id', $websiteIds)->get()) as $website) {
            $websites[$website->id] = $this->live($website);
        }

        return $websites;
    }

    public function indexable(int $limit): array
    {
        $websites = $this->online($this->withVersion()->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get())
            ->filter(fn (Website $website): bool => $this->sites->versionFacts($website, (int) $website->getAttribute('published_version_number'))['index'])
            ->map($this->live(...));

        return array_values($websites->all());
    }

    /**
     * Those whose workspace still exists and is not waiting to be deleted.
     *
     * @param  Collection<int, Website>  $websites
     * @return Collection<int, Website>
     */
    private function online(Collection $websites): Collection
    {
        $versions = $this->contentVersions->ofMany(array_values($websites->pluck('workspace_id')->unique()->all()));

        return $websites->filter(static fn (Website $website): bool => isset($versions[$website->workspace_id]));
    }

    /**
     * @return Builder<Website>
     */
    private function published(): Builder
    {
        return Website::withoutWorkspaceScope()->where('status', WebsiteStatus::Published)->whereNotNull('published_version_id');
    }

    /**
     * @return Builder<Website>
     */
    private function withVersion(): Builder
    {
        return $this->published()->select('websites.*')->addSelect(['published_version_number' => WebsiteVersion::withoutWorkspaceScope()
            ->select('number')
            ->whereColumn('website_versions.id', 'websites.published_version_id'),
        ]);
    }

    private function live(Website $website): LiveWebsite
    {
        $locales = $this->sites->versionFacts($website, (int) $website->getAttribute('published_version_number'))['locales'];
        $default = $locales[0] ?? $website->default_locale;
        $urls = [];

        foreach ($locales === [] ? [$default] : $locales as $locale) {
            $urls[$locale->value] = SiteAddress::url($website->slug, $locale, $default);
        }

        return new LiveWebsite(
            id: $website->id,
            workspaceId: $website->workspace_id,
            name: $website->name,
            presetKey: $website->preset_key,
            urls: $urls,
            publishedAt: $website->published_at === null ? null : CarbonImmutable::instance($website->published_at),
        );
    }
}
