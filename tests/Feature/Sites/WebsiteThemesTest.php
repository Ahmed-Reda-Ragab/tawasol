<?php

declare(strict_types=1);

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Creates a website from the Freelancer preset through the dashboard.
 */
function themedWebsite(): Website
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => 'freelancer']);

    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): Website => Website::query()->sole());
}

/**
 * @return array<int, array<string, mixed>>
 */
function storedSections(Website $website): array
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): array => PageSection::query()
        ->orderBy('id')->get(['type', 'variant', 'content', 'binding', 'sort_order'])->toArray());
}

it('shows every theme with a live preview of the owner\'s content and marks the current one', function (): void {
    $website = themedWebsite();

    $response = $this->get(route('websites.themes', $website))->assertOk();

    foreach (['minimal', 'modern', 'executive', 'vcard', 'tech'] as $key) {
        $response->assertSee(__("themes.{$key}.name"))
            ->assertSee(route('websites.preview', ['website' => $website, 'theme' => $key, 'embed' => 1]));
    }

    $response->assertSeeInOrder([__('themes.minimal.name'), __('websites.themes_page.current'), __('themes.modern.name'), __('websites.themes_page.apply')]);
});

it('links the gallery from the website page and names the current theme', function (): void {
    $website = themedWebsite();

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee(route('websites.themes', $website), false)
        ->assertSee(__('themes.minimal.name'));
});

it('applies a theme in one click without touching the content', function (): void {
    $website = themedWebsite();
    $sections = storedSections($website);

    $this->put(route('websites.theme.update', $website), ['theme' => 'executive'])
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status', __('websites.status_messages.theme_applied', ['theme' => __('themes.executive.name')]));

    expect($website->fresh()->template_key)->toBe('executive')
        ->and(storedSections($website))->toBe($sections);
});

it('rejects a theme that does not exist', function (mixed $theme): void {
    $website = themedWebsite();

    $this->from(route('websites.themes', $website))
        ->put(route('websites.theme.update', $website), ['theme' => $theme])
        ->assertRedirect(route('websites.themes', $website))
        ->assertSessionHasErrors('theme');

    expect($website->fresh()->template_key)->toBe('minimal');
})->with([
    'unknown' => ['brutalist'],
    'a path' => ['../minimal'],
    'empty' => [''],
]);

it('keeps the gallery and the theme switch inside the workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->view(fn (Website $website): string => route('websites.themes', $website))
        ->view(fn (Website $website): string => route('websites.preview', ['website' => $website, 'theme' => 'modern']))
        ->update(fn (Website $website): string => route('websites.theme.update', $website), ['theme' => 'modern'])
        ->assert();
});

it('is only for signed-in owners', function (): void {
    $website = themedWebsite();
    auth()->logout();

    $this->get(route('websites.themes', $website))->assertRedirect(route('login'));
    $this->put(route('websites.theme.update', $website), ['theme' => 'modern'])->assertRedirect(route('login'));
});
