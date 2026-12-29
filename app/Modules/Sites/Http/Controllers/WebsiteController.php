<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Exceptions\WebsiteLimitReached;
use App\Modules\Sites\Http\Requests\StoreWebsiteRequest;
use App\Modules\Sites\Http\Requests\UpdateWebsiteRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;
use App\Modules\Sites\Services\CurrentWebsite;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\Publication;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ShareKits;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Services\WebsiteInsights;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(CurrentWorkspace $current, Entitlements $entitlements, PresetRegistry $presets, WebsiteInsights $insights): View
    {
        Gate::authorize('viewAny', Website::class);

        $websites = Website::query()->latest()->get();

        return view('websites.index', [
            'websites' => $websites,
            'week' => $insights->weekForEach($websites),
            'remaining' => $entitlements->for($current->require())->remaining('websites.max'),
            'presets' => $presets,
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function create(CurrentWorkspace $current, Entitlements $entitlements, PresetRegistry $presets): View|RedirectResponse
    {
        Gate::authorize('create', Website::class);

        if ($entitlements->for($current->require())->remaining('websites.max') === 0) {
            return to_route('websites.index')->with('error', __('websites.limit_reached'))->with('upgrade', 'websites.max');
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
            return to_route('websites.index')->with('error', __('websites.limit_reached'))->with('upgrade', 'websites.max');
        }

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.created'));
    }

    public function show(Request $request, Website $website, SectionRegistry $sections, PresetRegistry $presets, ThemeRegistry $themes, Publication $publication, ShareKits $shareKits, WebsiteInsights $insights, CurrentWebsite $currentWebsite): View
    {
        Gate::authorize('view', $website);

        $currentWebsite->remember($website);

        $home = $website->pages()->with('sections')->first();
        $typesOnPage = ($home->sections ?? collect())->where('is_visible', true)->pluck('type')->all();

        /** @var User $user */
        $user = $request->user();

        return view('websites.show', [
            'website' => $website,
            'sections' => $home->sections ?? collect(),
            'autoReply' => AutoReplySettings::of($website),
            'headerAction' => HeaderAction::fromSettings($website->settings),
            'appointments' => AppointmentSettings::fromSettings($website->settings),
            'headerActions' => collect(HeaderAction::available($website->settings))->mapWithKeys(static fn (HeaderAction $choice): array => [
                $choice->value => in_array($choice->sectionType(), $typesOnPage, true)
                    ? $choice->label()
                    : __('websites.header_action.missing', ['choice' => $choice->label()]),
            ])->all(),
            'sectionTypes' => $sections,
            'preset' => $presets->find($website->preset_key),
            'theme' => $themes->findOrDefault($website->template_key),
            'publication' => $publication->state($website, $user),
            'share' => $shareKits->for($website),
            'languageChoices' => collect(SiteLanguages::cases())->mapWithKeys(static fn (SiteLanguages $choice): array => [$choice->value => $choice->label()])->all(),
            'languageChoice' => SiteLanguages::of($website->languages()),
            'week' => $insights->week($website),
            'days' => $insights->days($website),
        ]);
    }

    public function update(UpdateWebsiteRequest $request, Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        $changes = ['name' => $request->string('name')->toString()];

        if ($request->has('slug')) {
            $changes['slug'] = $request->string('slug')->toString();
        }

        $website->update($changes);

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.renamed'));
    }

    public function destroy(Website $website): RedirectResponse
    {
        Gate::authorize('delete', $website);

        $website->delete();

        return to_route('websites.index')->with('status', __('websites.status_messages.deleted', ['name' => $website->name]));
    }
}
