<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Exceptions\WebsiteLimitReached;
use App\Modules\Sites\Http\Requests\StoreWebsiteRequest;
use App\Modules\Sites\Http\Requests\UpdateWebsiteRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(CurrentWorkspace $current, Entitlements $entitlements, PresetRegistry $presets): View
    {
        Gate::authorize('viewAny', Website::class);

        return view('websites.index', [
            'websites' => Website::query()->latest()->get(),
            'remaining' => $entitlements->for($current->require())->remaining('websites.max'),
            'presets' => $presets,
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function create(CurrentWorkspace $current, Entitlements $entitlements, PresetRegistry $presets): View|RedirectResponse
    {
        Gate::authorize('create', Website::class);

        if ($entitlements->for($current->require())->remaining('websites.max') === 0) {
            return to_route('websites.index')->with('error', __('websites.limit_reached'));
        }

        return view('websites.create', [
            'presets' => $presets->all(),
            'languages' => collect(SiteLanguages::cases())->mapWithKeys(static fn (SiteLanguages $choice): array => [$choice->value => $choice->label()])->all(),
            'defaultLanguages' => SiteLanguages::startingWith($current->require()->defaultLocale),
        ]);
    }

    public function store(StoreWebsiteRequest $request, CreateWebsite $create, PresetRegistry $presets): RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $preset = $presets->find($request->string('preset')->toString());
        abort_if($preset === null, 422);

        try {
            $website = $create->handle(
                $request->string('name')->toString(),
                $preset,
                SiteLanguages::from($request->string('languages')->toString())->locales(),
            );
        } catch (WebsiteLimitReached) {
            return to_route('websites.index')->with('error', __('websites.limit_reached'));
        }

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.created'));
    }

    public function show(Website $website, SectionRegistry $sections, PresetRegistry $presets, ThemeRegistry $themes): View
    {
        Gate::authorize('view', $website);

        $home = $website->pages()->with('sections')->first();

        return view('websites.show', [
            'website' => $website,
            'sections' => $home->sections ?? collect(),
            'sectionTypes' => $sections,
            'preset' => $presets->find($website->preset_key),
            'theme' => $themes->findOrDefault($website->template_key),
        ]);
    }

    public function update(UpdateWebsiteRequest $request, Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        $website->update(['name' => $request->string('name')->toString()]);

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.renamed'));
    }

    public function destroy(Website $website): RedirectResponse
    {
        Gate::authorize('delete', $website);

        $website->delete();

        return to_route('websites.index')->with('status', __('websites.status_messages.deleted', ['name' => $website->name]));
    }
}
