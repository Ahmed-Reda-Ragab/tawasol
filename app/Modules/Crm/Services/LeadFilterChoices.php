<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * What the leads list and the pipeline board offer to filter by (P3-01): the
 * websites, forms (S27) and services the workspace's leads came through, named through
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
     * @return array{filters: LeadFilters, websites: array<string, string>, forms: array<string, string>, services: array<string, string>, tags: Collection<int, Tag>}
     */
    public function read(Request $request): array
    {
        $websites = $this->websites->names($this->distinct('website_id'));
        asort($websites);

        $forms = $this->forms($websites);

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
                array_map(strval(...), array_keys($forms)),
            ),
            'websites' => $websites,
            'forms' => $forms,
            'services' => $services,
            'tags' => $tags,
        ];
    }

    /**
     * The forms leads were sent with, by the section they are on: "Website · Section", or the
     * kind of form when the section is gone.
     *
     * @param  array<string, string>  $websites
     * @return array<string, string> section id => name
     */
    private function forms(array $websites): array
    {
        $forms = [];

        $sent = FormSubmission::query()
            ->whereNotNull('section_id')
            ->whereNotNull('lead_id')
            ->select(['section_id', 'website_id', 'form_type'])
            ->distinct()
            ->get();

        foreach ($sent as $form) {
            $website = $form->website_id === null ? null : ($websites[$form->website_id] ?? null);
            $section = $this->websites->sectionName((string) $form->section_id) ?? $form->form_type->label();
            $forms[(string) $form->section_id] = $website === null ? $section : "{$website} · {$section}";
        }

        asort($forms);

        return $forms;
    }

    /**
     * @return list<string>
     */
    private function distinct(string $column): array
    {
        return array_values(array_map(strval(...), Lead::query()->whereNotNull($column)->distinct()->pluck($column)->all()));
    }
}
