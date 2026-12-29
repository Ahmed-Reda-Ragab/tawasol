<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Workspace\Contracts\ContentVersions;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;

/**
 * Finds the website behind a public address (P1-10). A public request has no signed-in
 * user and no workspace yet (plan §12.5: host → website → workspace), so the lookup is
 * the one place that reads websites without the workspace scope; everything after it
 * runs inside the website's workspace.
 */
final class PublicSites
{
    /**
     * Published versions never change, so what is read from one is kept for a day.
     */
    private const int VERSION_FACTS_TTL = 86400;

    public function __construct(
        private readonly ContentVersions $contentVersions,
        private readonly CacheFactory $cache,
        private readonly SiteSeo $seo,
    ) {}

    /**
     * The website at {slug}.{sites.domain}, whatever its status, with the number of its
     * published version as published_version_number (null when it has none). Null when
     * no website, or only a deleted one, has the address.
     */
    public function find(string $slug): ?Website
    {
        if (! SiteAddress::isWellFormed($slug)) {
            return null;
        }

        return Website::withoutWorkspaceScope()
            ->where('slug', $slug)
            ->addSelect(['published_version_number' => WebsiteVersion::withoutWorkspaceScope()
                ->select('number')
                ->whereColumn('website_versions.id', 'websites.published_version_id'),
            ])
            ->first();
    }

    /**
     * The website's workspace content version (plan §5.9), or null when its workspace is gone.
     */
    public function contentVersion(Website $website): ?int
    {
        return $this->contentVersions->of($website->workspace_id);
    }

    /**
     * The published version's languages (its default first), whether it may be indexed, and
     * the services its forms offer (for ?service=), without loading its snapshot on every request.
     *
     * @return array{locales: list<Locale>, index: bool, services: list<string>}
     */
    public function versionFacts(Website $website, int $number): array
    {
        /** @var array{locales: list<string>, index: bool, services?: list<string>} $facts */
        $facts = $this->store()->remember(
            "site:{$website->id}:v{$number}:facts",
            self::VERSION_FACTS_TTL,
            function () use ($website): array {
                $snapshot = $this->snapshot($website);

                return [
                    'locales' => array_map(static fn (Locale $locale): string => $locale->value, $this->seo->locales($snapshot)),
                    'index' => $this->seo->indexable($snapshot),
                    'services' => $this->formServices($snapshot),
                ];
            },
        );

        return [
            'locales' => array_values(array_filter(array_map(Locale::tryFrom(...), $facts['locales']))),
            'index' => $facts['index'],
            'services' => array_values(array_filter($facts['services'] ?? [], is_string(...))),
        ];
    }

    /**
     * The values of every service choice in the snapshot's forms.
     *
     * @param  array<string, mixed>  $snapshot
     * @return list<string>
     */
    private function formServices(array $snapshot): array
    {
        $services = [];

        foreach (is_array($snapshot['form_schemas'] ?? null) ? $snapshot['form_schemas'] : [] as $schema) {
            foreach (is_array($schema['fields'] ?? null) ? $schema['fields'] : [] as $field) {
                if (($field['key'] ?? null) !== VisitorField::SERVICE || ! is_array($field['options'] ?? null)) {
                    continue;
                }

                foreach ($field['options'] as $option) {
                    if (is_string($option['value'] ?? null)) {
                        $services[$option['value']] = true;
                    }
                }
            }
        }

        return array_map(strval(...), array_keys($services));
    }

    /**
     * The published version's snapshot.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Website $website): array
    {
        return WebsiteVersion::withoutWorkspaceScope()->whereKey($website->published_version_id)->firstOrFail()->snapshot;
    }

    public function store(): Repository
    {
        $store = config('sites.cache.store');

        return $this->cache->store(is_string($store) && $store !== '' ? $store : null);
    }
}
