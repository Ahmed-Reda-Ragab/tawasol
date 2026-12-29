<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * What the leads list and the pipeline board offer to filter by (P3-01): the
 * websites and services the workspace's leads came through, named through
 * their modules' contracts, and the workspace's tags. Reads the request's
 * filters against those choices.
 */
final readonly class LeadFilterChoices
{
    public function __construct(
        private WebsiteDirectory $websites,
        private ServiceCatalog $services,
        private CurrentWorkspace $workspace,
    ) {}

    /**
     * @return array{filters: LeadFilters, websites: array<string, string>, services: array<string, string>, tags: Collection<int, Tag>}
     */
    public function read(Request $request): array
    {
        $websites = $this->websites->names($this->distinct('website_id'));
        asort($websites);

        $services = $this->services->names(Locale::current(), $this->distinct('service_id'));
        asort($services);

        $tags = Tag::query()->orderBy('name')->get();

        $user = $request->user();
        $timezone = ($user instanceof User ? $user->timezone : null)
            ?? $this->workspace->get()->timezone
            ?? LocalizedFormatter::DEFAULT_TIMEZONE;

        return [
            'filters' => LeadFilters::fromRequest(
                $request,
                array_map(strval(...), array_keys($websites)),
                array_map(strval(...), array_keys($services)),
                array_values(array_map(strval(...), $tags->modelKeys())),
                $timezone,
            ),
            'websites' => $websites,
            'services' => $services,
            'tags' => $tags,
        ];
    }

    /**
     * @return list<string>
     */
    private function distinct(string $column): array
    {
        return array_values(array_map(strval(...), Lead::query()->whereNotNull($column)->distinct()->pluck($column)->all()));
    }
}
