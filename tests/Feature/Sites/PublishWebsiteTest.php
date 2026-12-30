<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Media\Models\Media;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\PublishChecks;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inPublishingWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset (hero, about, services, contact, social) at the
 * address "sara", created through the dashboard, with a profile and one service.
 */
function publishableWebsite(string $languages = 'ar'): Website
{
    inPublishingWorkspace(function (): void {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    });

    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return inPublishingWorkspace(function (): Website {
        $website = Website::query()->sole();
        $website->update(['slug' => 'sara']);

        return $website;
    });
}

/**
 * The website's section of the given type.
 */
function publishableSection(Website $website, string $type): PageSection
{
    return inPublishingWorkspace(fn (): PageSection => $website->sections()->where('type', $type)->sole());
}

/**
 * Adds an FAQ section with one question to the website's home page.
 *
 * @param  array<string, string>  $answers  the answer per language
 */
function publishableFaq(Website $website, array $answers): PageSection
{
    return inPublishingWorkspace(fn (): PageSection => PageSection::factory()->for($website->pages()->sole(), 'page')->create([
        'type' => 'faq',
        'variant' => 'accordion',
        'sort_order' => 60,
        'content' => array_map(static fn (string $answer): array => [
            'title' => 'FAQ',
            'items' => [['id' => '01JFAQITEM0000000000000000', 'question' => 'When?', 'answer' => $answer]],
        ], $answers),
    ]));
}

/**
 * Adds an image to the website's library and shows it in the hero, in Arabic.
 */
function publishableHeroImage(Website $website): Media
{
    Storage::fake('local');
    Storage::fake('public');

    return inPublishingWorkspace(function () use ($website): Media {
        /** @var Media $image */
        $image = app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('me.jpg', 400, 300));
        $hero = $website->sections()->where('type', 'hero')->sole();
        $hero->update(['content' => [...$hero->content, 'ar' => [...$hero->contentFor('ar'), 'image' => $image->uuid]]]);

        return $image;
    });
}

it('publishes the draft as version 1, then as version 2 on update', function (): void {
    $website = publishableWebsite();
    $publish = route('websites.publication.store', $website);

    $this->post($publish)
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status', __('publishing.status.published', ['address' => SiteAddress::display('sara')]));

    $first = WebsiteVersion::withoutWorkspaceScope()->sole();
    expect($website->fresh())
        ->status->toBe(WebsiteStatus::Published)
        ->published_version_id->toBe($first->id)
        ->and($first)
        ->number->toBe(1)
        ->published_by->toBe($this->workspace->owner->id)
        ->workspace_id->toBe($this->workspace->id);

    $this->post($publish)->assertSessionHas('status', __('publishing.status.updated', ['version' => 2]));

    $second = WebsiteVersion::withoutWorkspaceScope()->where('number', 2)->sole();
    expect($website->fresh()->published_version_id)->toBe($second->id)
        ->and(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(2);
});

it('snapshots what the public site needs: visible sections, their images and their forms', function (): void {
    $website = publishableWebsite('ar_en');
    $image = publishableHeroImage($website);
    $hero = publishableSection($website, 'hero');
    $contact = publishableSection($website, 'contact');
    inPublishingWorkspace(fn (): bool => publishableSection($website, 'social')->update(['is_visible' => false]));

    $this->post(route('websites.publication.store', $website))->assertSessionHasNoErrors();

    $snapshot = WebsiteVersion::withoutWorkspaceScope()->sole()->snapshot;
    $sections = $snapshot['pages'][0]['sections'];

    expect($snapshot)
        ->toMatchArray([
            'snapshot_version' => 1,
            'name' => 'Studio Sara',
            'template_key' => 'minimal',
            'default_locale' => 'ar',
            'locales' => ['ar', 'en'],
            'images' => [$image->uuid],
        ])
        ->toHaveKeys(['style', 'settings', 'seo.title.ar', 'seo.title.en'])
        ->and(array_column($sections, 'type'))->toBe(['hero', 'about', 'services', 'contact'])
        ->and($sections[0])->toMatchArray([
            'id' => $hero->id,
            'variant' => $hero->variant,
            'schema_version' => $hero->schema_version,
            'sort_order' => $hero->sort_order,
        ])
        ->and($sections[0]['content']['ar']['image'])->toBe($image->uuid)
        ->and(array_keys($snapshot['form_schemas']))->toBe([$contact->id])
        ->and($snapshot['form_schemas'][$contact->id])->toMatchArray(['form_type' => 'contact', 'section_id' => $contact->id, 'locales' => ['ar', 'en']]);
});

it('refuses to publish while a check fails, and lists the problem', function (Closure $break, string $code): void {
    $website = publishableWebsite();
    inPublishingWorkspace(fn (): mixed => $break($website));

    $this->post(route('websites.publication.store', $website))
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('error', trans_choice('publishing.status.blocked', 1));

    expect(WebsiteVersion::withoutWorkspaceScope()->exists())->toBeFalse()
        ->and($website->fresh()->status)->toBe(WebsiteStatus::Draft);

    $this->get(route('websites.show', $website))->assertOk()->assertSee('data-check="'.$code.'"', false);
})->with([
    'a reserved address' => [fn (Website $website): bool => $website->forceFill(['slug' => 'admin'])->save(), 'slug'],
    'an email the owner has not confirmed' => [fn (): bool => test()->workspace->owner->forceFill(['email_verified_at' => null])->save(), 'email_unverified'],
    'no visible section' => [fn (Website $website): int => $website->sections()->update(['is_visible' => false]), 'no_sections'],
    'no title' => [fn (Website $website): mixed => $website->sections()->get()->each(fn (PageSection $section): bool => $section->update([
        'is_visible' => $section->type !== 'hero',
        'content' => ['ar' => [...$section->contentFor('ar'), 'title' => '']],
    ])), 'no_heading'],
    'a required field empty in the default language' => [fn (Website $website): PageSection => publishableFaq($website, ['ar' => '']), 'incomplete_section'],
]);

it('refuses to publish while another language misses required text, naming that language, and publishes once it is written', function (): void {
    $website = publishableWebsite('ar_en');
    $faq = publishableFaq($website, ['ar' => 'غدًا', 'en' => '']);
    $publish = route('websites.publication.store', $website);

    $this->post($publish)->assertSessionHas('error', trans_choice('publishing.status.blocked', 1));

    $problems = inPublishingWorkspace(fn (): array => app(PublishChecks::class)->run($website->fresh())->problems);
    $missing = collect($problems)->firstWhere('code', 'missing_translation');

    expect(WebsiteVersion::withoutWorkspaceScope()->exists())->toBeFalse()
        ->and($missing)->not->toBeNull()
        ->and($missing->blocking)->toBeTrue()
        ->and($missing->sectionId)->toBe($faq->id)
        ->and($missing->message)->toContain(Locale::English->nativeName())
        ->and(collect($problems)->where('code', 'incomplete_section'))->toBeEmpty();

    $this->get(route('websites.show', $website))->assertOk()->assertSee('data-check="missing_translation"', false);

    inPublishingWorkspace(fn (): bool => $faq->update(['content' => [
        ...$faq->content,
        'en' => ['title' => 'FAQ', 'items' => [['id' => '01JFAQITEM0000000000000000', 'question' => 'When?', 'answer' => 'Tomorrow']]],
    ]]));

    $this->post($publish)->assertSessionHas('status', __('publishing.status.published', ['address' => SiteAddress::display('sara')]));

    expect(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(1);
});

it('marks a section in the editor with each language it misses required text in, until it is written', function (): void {
    $website = publishableWebsite('ar_en');
    $faq = publishableFaq($website, ['ar' => 'غدًا', 'en' => '']);
    $editor = route('websites.sections.index', $website);

    $html = $this->get($editor)->assertOk()->assertSee(__('editor.list.incomplete', ['language' => 'English']))->getContent();
    preg_match('/<li[^>]*data-section-row="'.$faq->id.'".*?<\/li>/s', $html, $row);

    expect(substr_count($html, 'data-incomplete="en"'))->toBe(1)
        ->and($html)->not->toContain('data-incomplete="ar"')
        ->and($row[0] ?? '')->toContain('data-incomplete="en"');

    inPublishingWorkspace(fn (): bool => $faq->update(['content' => [
        ...$faq->content,
        'en' => ['title' => 'FAQ', 'items' => [['id' => '01JFAQITEM0000000000000000', 'question' => 'When?', 'answer' => 'Tomorrow']]],
    ]]));

    $this->get($editor)->assertOk()->assertDontSee('data-incomplete', false);
});

it('does not ask for a language the website is not in', function (): void {
    $website = publishableWebsite('ar');
    publishableFaq($website, ['ar' => 'غدًا', 'en' => '']);

    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');

    expect(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(1);
});

it('publishes with warnings, and lists them', function (string $languages, Closure $arrange, string $code): void {
    $website = publishableWebsite($languages);
    inPublishingWorkspace(fn (): mixed => $arrange($website));

    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');

    expect(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(1);
    $this->get(route('websites.show', $website))->assertOk()->assertSee('data-check="'.$code.'"', false);
})->with([
    'a button to a hidden section' => ['ar', fn (Website $website): bool => publishableSection($website, 'services')->update(['is_visible' => false]), 'broken_link'],
    'no way to get in touch' => ['ar', function (Website $website): void {
        publishableSection($website, 'contact')->update(['is_visible' => false]);
        ProfessionalProfile::query()->sole()->update(['public_email' => null, 'public_phone' => null]);
    }, 'no_contact'],
    'the temporary address' => ['ar', fn (Website $website): bool => $website->update(['slug' => 'site-a1b2c3d4']), 'provisional_address'],
]);

it('shows where the website is online and whether the draft has changes since', function (): void {
    $website = publishableWebsite();
    $show = route('websites.show', $website);

    $this->get($show)->assertOk()
        ->assertSeeText(__('publishing.state.not_live'))
        ->assertSeeText(__('publishing.checks.all_good'))
        ->assertSeeText(__('publishing.actions.publish'));

    $this->post(route('websites.publication.store', $website));

    $this->get($show)->assertOk()
        ->assertSee('href="'.SiteAddress::url('sara').'"', false)
        ->assertSeeText(__('publishing.actions.copy'))
        ->assertSeeText(__('publishing.state.up_to_date'))
        ->assertDontSeeText(__('publishing.state.changes'))
        ->assertSeeText(__('publishing.actions.unpublish'));

    inPublishingWorkspace(fn (): bool => publishableSection($website, 'about')->update(['is_visible' => false]));

    $this->get($show)->assertOk()
        ->assertSeeText(__('publishing.state.changes'))
        ->assertSeeText(__('publishing.actions.update'));
});

it('puts the publish control in the editor header', function (): void {
    $website = publishableWebsite();
    $editor = route('websites.sections.index', $website);

    $this->get($editor)->assertOk()
        ->assertSee('action="'.route('websites.publication.store', $website).'"', false)
        ->assertSeeText(__('publishing.actions.publish'));

    $this->post(route('websites.publication.store', $website));
    inPublishingWorkspace(fn (): bool => publishableSection($website, 'about')->update(['is_visible' => false]));

    $this->get($editor)->assertOk()
        ->assertSeeText(__('publishing.state.changes'))
        ->assertSeeText(__('publishing.actions.update'))
        ->assertSee('href="'.SiteAddress::url('sara').'"', false);
});

it('takes the website offline and puts it back online as a new version', function (): void {
    $website = publishableWebsite();
    $publication = route('websites.publication.store', $website);
    $this->post($publication);
    $first = $website->fresh()->published_version_id;

    $this->delete(route('websites.publication.destroy', $website))
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status', __('publishing.status.unpublished'));

    expect($website->fresh())
        ->status->toBe(WebsiteStatus::Unpublished)
        ->published_version_id->toBe($first);

    $this->post($publication)->assertSessionHas('status', __('publishing.status.published', ['address' => SiteAddress::display('sara')]));

    $live = $website->fresh();
    expect($live->status)->toBe(WebsiteStatus::Published)
        ->and(WebsiteVersion::withoutWorkspaceScope()->whereKey($live->published_version_id)->value('number'))->toBe(2);
});

it('does not let the owner publish or unpublish a suspended website', function (): void {
    $website = publishableWebsite();
    $website->forceFill(['status' => WebsiteStatus::Suspended])->save();

    $this->post(route('websites.publication.store', $website))
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('error', __('publishing.status.suspended'));
    $this->delete(route('websites.publication.destroy', $website));

    expect(WebsiteVersion::withoutWorkspaceScope()->exists())->toBeFalse()
        ->and($website->fresh()->status)->toBe(WebsiteStatus::Suspended);
});

it('keeps images the online version shows in the library', function (): void {
    $website = publishableWebsite();
    $image = publishableHeroImage($website);
    $hero = publishableSection($website, 'hero');
    $this->post(route('websites.publication.store', $website));
    inPublishingWorkspace(fn (): bool => $hero->update(['content' => ['ar' => [...$hero->contentFor('ar'), 'image' => null]]]));

    $this->deleteJson(route('websites.media.destroy', [$website, $image->uuid]))
        ->assertConflict()
        ->assertExactJson([
            'message' => __('media.in_use_published'),
            'used_in' => [['section_id' => $hero->id, 'type' => 'hero', 'published' => true]],
        ]);
    $this->assertModelExists($image);

    $this->delete(route('websites.publication.destroy', $website));

    $this->deleteJson(route('websites.media.destroy', [$website, $image->uuid]))->assertNoContent();
    $this->assertModelMissing($image);
});

it('keeps the social image of the SEO settings in the library', function (): void {
    $website = publishableWebsite();
    $image = publishableHeroImage($website);
    $hero = publishableSection($website, 'hero');
    inPublishingWorkspace(function () use ($website, $hero, $image): void {
        $hero->update(['content' => ['ar' => [...$hero->contentFor('ar'), 'image' => null]]]);
        $website->update(['seo' => [...$website->seo, 'image' => ['ar' => $image->uuid]]]);
    });

    $this->deleteJson(route('websites.media.destroy', [$website, $image->uuid]))
        ->assertConflict()
        ->assertJsonPath('used_in', [['section_id' => null, 'type' => 'seo']]);
});

it('keeps publishing inside the workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->update(fn (Website $website): string => route('websites.publication.store', $website), [], 'POST')
        ->delete(fn (Website $website): string => route('websites.publication.destroy', $website))
        ->assert();

    expect(WebsiteVersion::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('is only for signed-in owners', function (): void {
    $website = publishableWebsite();
    auth()->logout();

    $this->post(route('websites.publication.store', $website))->assertRedirect(route('login'));
    $this->delete(route('websites.publication.destroy', $website))->assertRedirect(route('login'));
});

it('lets a published website, or its whole workspace, be deleted for good with its versions', function (string $what): void {
    $website = publishableWebsite();
    $this->post(route('websites.publication.store', $website));
    $this->post(route('websites.publication.store', $website));

    if ($what === 'website') {
        inPublishingWorkspace(fn (): ?bool => $website->forceDelete());
    } else {
        $this->workspace->forceDelete();
    }

    expect(Website::withoutWorkspaceScope()->withTrashed()->exists())->toBeFalse()
        ->and(WebsiteVersion::withoutWorkspaceScope()->exists())->toBeFalse();
})->with(['website', 'workspace']);
