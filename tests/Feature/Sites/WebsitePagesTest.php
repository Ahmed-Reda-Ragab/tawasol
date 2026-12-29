<?php

declare(strict_types=1);

use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Runs the callback inside the test's workspace, for creating and reading websites.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inSitesWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function websiteForm(array $overrides = []): array
{
    return ['name' => 'Studio Sara', 'languages' => 'ar', 'preset' => 'freelancer', ...$overrides];
}

function allowWebsites(?int $max): void
{
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'websites.max' => $max]]);
}

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('websites.index'))->assertRedirect(route('login'));
});

it('invites the owner to create a first website, with Websites marked in the sidebar', function (): void {
    $response = $this->get(route('websites.index'))
        ->assertOk()
        ->assertSee(__('websites.empty.title'))
        ->assertSee(route('websites.create'));

    expect($response->getContent())->toMatch('#<a\s+href="'.preg_quote(route('websites.index'), '#').'"\s+aria-current="page"#');
});

it('opens the new-website form on the workspace language with the Freelancer preset', function (): void {
    $this->get(route('websites.create'))
        ->assertOk()
        ->assertSee('<option value="ar" selected>', false)
        ->assertSee('name="preset" value="freelancer"', false)
        ->assertSee(__('presets.freelancer.name'));
});

it('builds the website from the preset in the chosen languages', function (string $choice, array $locales): void {
    $response = $this->post(route('websites.store'), websiteForm(['languages' => $choice]));

    $website = inSitesWorkspace(fn (): Website => Website::query()->sole());
    $sections = inSitesWorkspace(fn () => PageSection::query()->orderBy('sort_order')->get());

    $response->assertRedirect(route('websites.show', $website))->assertSessionHas('status');

    expect($website->name)->toBe('Studio Sara')
        ->and($website->status)->toBe(WebsiteStatus::Draft)
        ->and($website->slug)->toMatch('/^site-[a-z0-9]{8}$/')
        ->and($website->template_key)->toBe('minimal')
        ->and($website->default_locale->value)->toBe($locales[0])
        ->and($website->locales)->toBe($locales)
        ->and($sections->pluck('type')->all())->toBe(['hero', 'about', 'services', 'contact', 'social'])
        ->and(array_keys($sections->firstWhere('type', 'contact')->content))->toEqualCanonicalizing($locales)
        ->and($sections->firstWhere('type', 'services')->binding)->toEqual(['source' => 'catalog.services', 'ids' => null, 'limit' => 6]);
})->with([
    'Arabic only' => ['ar', ['ar']],
    'English only' => ['en', ['en']],
    'Arabic first' => ['ar_en', ['ar', 'en']],
    'English first' => ['en_ar', ['en', 'ar']],
]);

it('starts each language with the preset demo copy in that language', function (): void {
    $this->post(route('websites.store'), websiteForm(['languages' => 'ar_en']));

    $contact = inSitesWorkspace(fn (): PageSection => PageSection::query()->where('type', 'contact')->sole());

    expect($contact->content['ar']['title'])->toBe('عندك مشروع؟')
        ->and($contact->content['en']['title'])->toBe('Have a project in mind?');
});

it('validates the new website', function (array $input, string $field): void {
    $this->from(route('websites.create'))
        ->post(route('websites.store'), websiteForm($input))
        ->assertRedirect(route('websites.create'))
        ->assertSessionHasErrors($field);

    expect(inSitesWorkspace(fn (): int => Website::query()->count()))->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 121)], 'name'],
    'unknown language choice' => [['languages' => 'fr'], 'languages'],
    'unknown preset' => [['preset' => 'bakery'], 'preset'],
]);

it('lists the websites with their status and languages', function (): void {
    inSitesWorkspace(fn (): Website => Website::factory()->create(['name' => 'Studio Sara', 'locales' => ['ar', 'en']]));

    $this->get(route('websites.index'))
        ->assertOk()
        ->assertSee('Studio Sara')
        ->assertSee(__('websites.status.draft'))
        ->assertSee('العربية · English');
});

it('shows the website with its home page sections and preview links', function (): void {
    $this->post(route('websites.store'), websiteForm(['languages' => 'ar_en']));
    $website = inSitesWorkspace(fn (): Website => Website::query()->sole());

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSeeInOrder([__('sections.types.hero'), __('sections.types.about'), __('sections.types.services'), __('sections.types.contact'), __('sections.types.social')])
        ->assertSee(route('websites.preview', ['website' => $website, 'lang' => 'en']), false)
        ->assertSee(__('websites.show.address_pending'));
});

it('renames the website', function (): void {
    $website = inSitesWorkspace(fn (): Website => Website::factory()->create(['name' => 'Old name']));

    $this->put(route('websites.update', $website), ['name' => 'New name'])
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status');

    expect($website->fresh()?->name)->toBe('New name');
});

it('requires a name when renaming', function (): void {
    $website = inSitesWorkspace(fn (): Website => Website::factory()->create(['name' => 'Kept']));

    $this->put(route('websites.update', $website), ['name' => ''])->assertSessionHasErrors('name');

    expect($website->fresh()?->name)->toBe('Kept');
});

it('deletes the website softly and drops it from the list', function (): void {
    $website = inSitesWorkspace(fn (): Website => Website::factory()->create(['name' => 'Studio Sara']));

    $this->delete(route('websites.destroy', $website))
        ->assertRedirect(route('websites.index'))
        ->assertSessionHas('status');

    expect(Website::withoutWorkspaceScope()->withTrashed()->find($website->id)?->trashed())->toBeTrue();

    $this->get(route('websites.index'))->assertDontSee(route('websites.show', $website));
    $this->get(route('websites.show', $website))->assertNotFound();
});

describe('plan limit', function (): void {
    it('refuses a website beyond the plan limit, on the form and on submit', function (): void {
        allowWebsites(1);
        inSitesWorkspace(fn (): Website => Website::factory()->create());

        $this->get(route('websites.create'))
            ->assertRedirect(route('websites.index'))
            ->assertSessionHas('error', __('websites.limit_reached'));

        $this->post(route('websites.store'), websiteForm())
            ->assertRedirect(route('websites.index'))
            ->assertSessionHas('error', __('websites.limit_reached'));

        expect(inSitesWorkspace(fn (): int => Website::query()->count()))->toBe(1);
    });

    it('hides the new-website button at the limit and says how many are left before it', function (int $max, int $existing, bool $canCreate): void {
        allowWebsites($max);
        inSitesWorkspace(fn () => Website::factory()->count($existing)->create());
        $left = $max - $existing;

        $response = $this->get(route('websites.index'))
            ->assertOk()
            ->assertSee(trans_choice('websites.remaining', $left, ['count' => $left]));

        $canCreate ? $response->assertSee(route('websites.create')) : $response->assertDontSee(route('websites.create'));
    })->with([
        'at the limit' => [1, 1, false],
        'one left' => [3, 2, true],
        'several left' => [3, 0, true],
    ]);

    it('counts only live websites of this workspace', function (): void {
        allowWebsites(1);
        $deleted = inSitesWorkspace(fn (): Website => Website::factory()->create());
        inSitesWorkspace(fn () => $deleted->delete());
        app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Website => Website::factory()->create());

        $this->post(route('websites.store'), websiteForm())->assertSessionHasNoErrors()->assertSessionMissing('error');

        expect(inSitesWorkspace(fn (): int => Website::query()->count()))->toBe(1);
    });

    it('says nothing about a limit on an unlimited plan', function (): void {
        allowWebsites(null);

        $response = $this->get(route('websites.index'))->assertOk();

        foreach ([0, 1, 2] as $left) {
            $response->assertDontSee(trans_choice('websites.remaining', $left, ['count' => $left]));
        }
    });
});

it('keeps websites inside their workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create(['name' => 'Isolated site']))
        ->list(route('websites.index'), fn (Website $website): string => $website->name)
        ->view(fn (Website $website): string => route('websites.show', $website))
        ->view(fn (Website $website): string => route('websites.preview', $website))
        ->update(fn (Website $website): string => route('websites.update', $website), ['name' => 'Taken over'])
        ->delete(fn (Website $website): string => route('websites.destroy', $website))
        ->assert();
});
