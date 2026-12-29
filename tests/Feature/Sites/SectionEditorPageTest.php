<?php

declare(strict_types=1);

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * A two-language website from the Freelancer preset, created through the dashboard.
 */
function editorPageWebsite(): Website
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => 'freelancer']);

    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): Website => Website::query()->sole());
}

function editorPageSection(Website $website, string $type): PageSection
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): PageSection => PageSection::query()
        ->where('website_id', $website->id)->where('type', $type)->sole());
}

it('opens on the first section with its form, the section list and a live preview', function (string $locale, string $dir): void {
    $this->workspace->owner->forceFill(['locale' => $locale])->save();
    $website = editorPageWebsite();
    $hero = editorPageSection($website, 'hero');

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSee($website->name)
        ->assertSee('action="'.route('websites.sections.update', [$website, $hero]).'"', false)
        ->assertSee('name="content[ar][title]"', false)
        ->assertSee('name="content[en][title]"', false)
        ->assertSee('name="variant"', false)
        ->assertSee('name="settings[in_menu]"', false)
        ->assertSee('src="'.e(route('websites.preview', ['website' => $website, 'embed' => 1, 'lang' => 'ar'])).'"', false)
        ->assertSee(route('websites.show', $website))
        ->assertSee(route('websites.themes', $website))
        ->assertSeeInOrder([__('sections.types.hero'), __('sections.types.about'), __('sections.types.services'), __('sections.types.contact'), __('sections.types.social')])
        ->assertSee(__('editor.panels.sections'))
        ->assertSee(__('editor.panels.form'))
        ->assertSee(__('editor.panels.preview'));
})->with([
    'Arabic' => ['ar', 'rtl'],
    'English' => ['en', 'ltr'],
]);

it('opens the section named in the address, on the form panel', function (): void {
    $website = editorPageWebsite();
    $services = editorPageSection($website, 'services');

    $response = $this->get(route('websites.sections.index', ['website' => $website, 'section' => $services->id]))
        ->assertOk()
        ->assertSee('action="'.route('websites.sections.update', [$website, $services]).'"', false)
        ->assertSee('name="content[ar][show_prices]"', false)
        ->assertDontSee('name="content[en][show_prices]"', false);

    expect($response->getContent())->toMatch('/data-tab="form"\s+aria-selected="true"/');
});

it('falls back to the first section when the address names a section of another website', function (): void {
    $website = editorPageWebsite();
    $foreign = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): PageSection => PageSection::factory()->create(['type' => 'contact', 'variant' => 'form']));

    $this->get(route('websites.sections.index', ['website' => $website, 'section' => $foreign->id]))
        ->assertOk()
        ->assertSee('action="'.route('websites.sections.update', [$website, editorPageSection($website, 'hero')]).'"', false)
        ->assertDontSee(route('websites.sections.update', [$website, $foreign]));
});

it('labels every list button with the section it acts on and disables moves past the ends', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $website = editorPageWebsite();
    $about = editorPageSection($website, 'about');
    $name = __('sections.types.about', [], 'en').': '.$about->content['ar']['title'];
    $response = $this->get(route('websites.sections.index', $website))->assertOk();

    foreach (['move_up', 'move_down', 'hide', 'duplicate', 'delete'] as $action) {
        $response->assertSee('aria-label="'.e(__('editor.list.'.$action, ['section' => $name], 'en')).'"', false);
    }

    $response->assertSee('action="'.route('websites.sections.position', [$website, $about]).'"', false)
        ->assertSee('action="'.route('websites.sections.copy', [$website, $about]).'"', false)
        ->assertSee('action="'.route('websites.sections.destroy', [$website, $about]).'"', false)
        ->assertSee(e(__('editor.delete.confirm', ['section' => $name], 'en')), false)
        ->assertSee('aria-live="polite"', false);

    expect($response->getContent())
        ->toMatch('/data-focus-key="up:'.editorPageSection($website, 'hero')->id.'"\s+disabled/')
        ->toMatch('/data-focus-key="down:'.editorPageSection($website, 'social')->id.'"\s+disabled/')
        ->not->toMatch('/data-focus-key="up:'.$about->id.'"\s+disabled/');
});

it('marks hidden sections and offers to show them again', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $website = editorPageWebsite();
    $hero = editorPageSection($website, 'hero');
    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])->assertOk();

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee(__('editor.list.hidden', [], 'en'))
        ->assertSee(__('editor.form.hidden_note', [], 'en'))
        ->assertSee('aria-label="'.e(__('editor.list.show', ['section' => __('sections.types.hero', [], 'en')], 'en')).'"', false);
});

it('offers every section type by category, with its layouts, in the add-section picker', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $website = editorPageWebsite();

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee('action="'.route('websites.sections.store', $website).'"', false)
        ->assertSeeInOrder([__('editor.categories.content', [], 'en'), __('sections.types.hero', [], 'en'), __('editor.types.hero', [], 'en')])
        ->assertSee(__('editor.categories.catalog_bound', [], 'en'))
        ->assertSee(__('editor.categories.form', [], 'en'))
        ->assertSee(__('editor.categories.profile_bound', [], 'en'))
        ->assertSee('name="variant" value="centered"', false)
        ->assertSee('name="variant" value="footer"', false)
        ->assertSee(__('editor.variants.footer', [], 'en'))
        ->assertSee(__('editor.picker.at_end', [], 'en'));
});

it('invites the owner to add a first section when the page is empty', function (): void {
    $website = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): Website => Website::factory()->create());

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee(__('editor.form.empty_title'))
        ->assertSee(__('editor.list.add'))
        ->assertDontSee('data-editor-form', false);
});

it('opens the editor from the website page', function (): void {
    $website = editorPageWebsite();

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee('href="'.route('websites.sections.index', $website).'"', false)
        ->assertSee(__('websites.show.edit'));
});

/**
 * How one entry of the editor's config is printed in the page (@js).
 */
function editorPageConfigEntry(string $key, string $value): string
{
    return Str::between((string) Js::from([$key => $value]), "JSON.parse('{", "}')");
}

it('offers phone, tablet and desktop widths for the preview as pressed toggle buttons', function (string $locale): void {
    $this->workspace->owner->forceFill(['locale' => $locale])->save();
    $website = editorPageWebsite();

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee('role="group" aria-label="'.__('editor.preview.device', [], $locale).'"', false)
        ->assertSeeInOrder(['data-device="mobile"', 'data-device="tablet"', 'data-device="desktop"'], false)
        ->assertSee("x-bind:aria-pressed=\"(device === 'tablet').toString()\"", false)
        ->assertSee("x-on:click=\"setDevice('desktop')\"", false)
        ->assertSeeInOrder([__('editor.preview.mobile', [], $locale), __('editor.preview.tablet', [], $locale), __('editor.preview.desktop', [], $locale)])
        ->assertSee('title="'.__('editor.preview.tablet_hint', [], $locale).'"', false)
        ->assertSee(editorPageConfigEntry('deviceKey', 'tawasol.editor.device.'.$this->workspace->owner->id), false);
})->with(['ar', 'en']);

it('gives the editor the live preview address of the selected section', function (): void {
    $website = editorPageWebsite();
    $services = editorPageSection($website, 'services');

    $this->get(route('websites.sections.index', ['website' => $website, 'section' => $services->id]))
        ->assertOk()
        ->assertSee(editorPageConfigEntry('livePreviewUrl', route('websites.sections.preview', [$website, $services])), false);
});

it('keeps the publish state and the undo button in the regions the editor refreshes after every change', function (): void {
    $website = editorPageWebsite();

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee('<div id="editor-undo" data-editor-region class="contents">', false)
        ->assertSee('<div id="editor-publish" data-editor-region class="contents">', false)
        ->assertSee('action="'.route('websites.undo.store', $website).'"', false);
});

it('lets only the editor\'s embedded preview take live drawings of a section', function (): void {
    $website = editorPageWebsite();

    $this->get(route('websites.preview', ['website' => $website, 'embed' => 1]))
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl" data-editor-frame>', false);

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertDontSee('data-editor-frame', false);
});
