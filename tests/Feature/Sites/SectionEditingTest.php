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
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inEditorWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset, created through the dashboard: hero, about,
 * services, contact and social, in that order.
 */
function editedWebsite(string $languages = 'ar_en'): Website
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return inEditorWorkspace(fn (): Website => Website::query()->sole());
}

function editedSection(Website $website, string $type, int $nth = 0): PageSection
{
    return inEditorWorkspace(fn (): PageSection => PageSection::query()
        ->where('website_id', $website->id)
        ->where('type', $type)
        ->orderBy('sort_order')
        ->get()[$nth]);
}

/**
 * The page's sections in order, as "type:sort_order".
 *
 * @return list<string>
 */
function sectionOrder(Website $website): array
{
    return inEditorWorkspace(fn (): array => PageSection::query()
        ->where('website_id', $website->id)
        ->orderBy('sort_order')
        ->get()
        ->map(fn (PageSection $section): string => "{$section->type}:{$section->sort_order}")
        ->all());
}

/**
 * Hero content for both languages; $en overrides the English values.
 *
 * @param  array<string, mixed>  $en
 * @return array<string, array<string, mixed>>
 */
function heroContent(array $en = []): array
{
    return [
        'ar' => ['title' => 'سارة منصور', 'subtitle' => 'مصممة هويات', 'button_label' => 'تواصل معي', 'show_photo' => '1'],
        'en' => ['title' => 'Sara Mansour', 'subtitle' => 'Brand designer', 'button_label' => 'Get in touch', 'show_photo' => '0', ...$en],
    ];
}

it('sends guests to the sign-in page from every editor route', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');
    auth()->logout();

    $this->get(route('websites.sections.index', $website))->assertRedirect(route('login'));
    $this->post(route('websites.sections.store', $website), ['type' => 'about', 'variant' => 'text'])->assertRedirect(route('login'));
    $this->put(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])->assertRedirect(route('login'));
    $this->delete(route('websites.sections.destroy', [$website, $hero]))->assertRedirect(route('login'));
    $this->put(route('websites.sections.position', [$website, $hero]), ['direction' => 'down'])->assertRedirect(route('login'));
    $this->post(route('websites.sections.copy', [$website, $hero]))->assertRedirect(route('login'));

    expect(sectionOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50']);
});

it('adds a section at the end with the type\'s starting copy in every website language', function (): void {
    $website = editedWebsite();

    $response = $this->postJson(route('websites.sections.store', $website), ['type' => 'about', 'variant' => 'text'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'about')
        ->assertJsonPath('data.variant', 'text')
        ->assertJsonPath('data.is_visible', true)
        ->assertJsonPath('data.in_menu', true)
        ->assertJsonPath('data.sort_order', 60)
        ->assertJsonPath('data.content.ar.title', __('sections.defaults.about.title', [], 'ar'))
        ->assertJsonPath('data.content.en.title', __('sections.defaults.about.title', [], 'en'));

    expect(array_keys($response->json('data')))->toBe(['id', 'type', 'variant', 'is_visible', 'in_menu', 'sort_order', 'content'])
        ->and(sectionOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50', 'about:60']);
});

it('adds a section right after the chosen one and opens it in the editor', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');

    $response = $this->post(route('websites.sections.store', $website), ['type' => 'contact', 'variant' => 'form', 'after' => $hero->id]);

    $added = editedSection($website, 'contact');
    $response->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $added->id, 'panel' => 'form']))
        ->assertSessionHas('status', __('editor.status.added', ['section' => __('sections.types.contact')]));

    expect(sectionOrder($website))->toBe(['hero:10', 'contact:20', 'about:30', 'services:40', 'contact:50', 'social:60']);
});

it('gives a website without a page its home page back when a section is added', function (): void {
    $website = inEditorWorkspace(fn (): Website => Website::factory()->create());

    $this->postJson(route('websites.sections.store', $website), ['type' => 'hero', 'variant' => 'centered'])
        ->assertCreated()
        ->assertJsonPath('data.sort_order', 10);

    expect(inEditorWorkspace(fn (): string => $website->pages()->sole()->key))->toBe('home');
});

it('rejects a section type or layout the registry does not have', function (array $input, string $field): void {
    $website = editedWebsite();

    $this->postJson(route('websites.sections.store', $website), $input)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(sectionOrder($website))->toHaveCount(5);
})->with([
    'unknown type' => [['type' => 'carousel', 'variant' => 'centered'], 'type'],
    'no type' => [['variant' => 'centered'], 'type'],
    'layout of another type' => [['type' => 'hero', 'variant' => 'footer'], 'variant'],
    'no layout' => [['type' => 'hero'], 'variant'],
]);

it('refuses to place a new section after a section of another website', function (): void {
    $website = editedWebsite();
    $otherHero = inEditorWorkspace(fn (): PageSection => PageSection::factory()->create());

    $this->from(route('websites.sections.index', $website))
        ->post(route('websites.sections.store', $website), ['type' => 'hero', 'variant' => 'centered', 'after' => $otherHero->id])
        ->assertRedirect(route('websites.sections.index', $website))
        ->assertSessionHasErrors('after');

    expect(sectionOrder($website))->toHaveCount(5);
});

it('saves the content in every language, the layout and the menu choice', function (): void {
    $website = editedWebsite();
    $about = editedSection($website, 'about');

    $this->putJson(route('websites.sections.update', [$website, $about]), [
        'content' => [
            'ar' => ['title' => 'من أنا', 'body' => '<p>مصممة<script>alert(1)</script></p>'],
            'en' => ['title' => 'Who I am', 'body' => '<p>Designer</p>'],
        ],
        'variant' => 'text',
        'settings' => ['in_menu' => '0'],
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $about->id)
        ->assertJsonPath('data.in_menu', false)
        ->assertJsonPath('data.content.ar.body', '<p>مصممة</p>')
        ->assertJsonPath('data.content.en.title', 'Who I am');

    $about = $about->fresh();
    expect($about->content['ar'])->toEqual(['title' => 'من أنا', 'body' => '<p>مصممة</p>'])
        ->and($about->settings)->toBe(['in_menu' => false])
        ->and($about->is_visible)->toBeTrue();
});

it('returns to the editor with the section selected after a save without JavaScript', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');

    $this->put(route('websites.sections.update', [$website, $hero]), ['content' => heroContent(), 'variant' => 'centered', 'settings' => ['in_menu' => '1']])
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $hero->id, 'panel' => 'form']))
        ->assertSessionHas('status', __('editor.status.saved', ['section' => __('sections.types.hero').': سارة منصور']));

    expect($hero->fresh()->content['en']['subtitle'])->toBe('Brand designer')
        ->and($hero->fresh()->settings)->toBe(['in_menu' => true]);
});

it('hides and shows a section without touching its content, layout or settings', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');
    $this->putJson(route('websites.sections.update', [$website, $hero]), ['content' => heroContent(), 'settings' => ['in_menu' => '1']])->assertOk();
    $before = $hero->fresh()->only(['content', 'variant', 'settings', 'sort_order']);

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])
        ->assertOk()
        ->assertJsonPath('data.is_visible', false);

    expect($hero->fresh()->is_visible)->toBeFalse()
        ->and($hero->fresh()->only(['content', 'variant', 'settings', 'sort_order']))->toBe($before);

    $this->put(route('websites.sections.update', [$website, $hero]), ['is_visible' => '1'])
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $hero->id, 'panel' => 'sections']))
        ->assertSessionHas('status', __('editor.status.shown', ['section' => __('sections.types.hero').': سارة منصور']));

    expect($hero->fresh()->is_visible)->toBeTrue();
});

it('rejects content that breaks the type\'s rules, naming the field and its language', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');
    $stored = $hero->content;

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['content' => heroContent(['title' => str_repeat('a', 121)])])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.en.title' => __('sections.fields.title').' (English)']);

    expect($hero->fresh()->content)->toBe($stored);
});

it('rejects content in a language the website does not use', function (): void {
    $website = editedWebsite('ar');
    $hero = editedSection($website, 'hero');

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['content' => heroContent()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content']);
});

it('rejects a layout the section type does not have', function (): void {
    $website = editedWebsite();
    $hero = editedSection($website, 'hero');

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['variant' => 'footer'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['variant']);

    expect($hero->fresh()->variant)->toBe('centered');
});

it('moves a section one place up or down and keeps the order continuous', function (): void {
    $website = editedWebsite();

    $this->putJson(route('websites.sections.position', [$website, editedSection($website, 'services')]), ['direction' => 'up'])
        ->assertOk()
        ->assertJsonPath('data.type', 'services')
        ->assertJsonPath('data.sort_order', 20);

    expect(sectionOrder($website))->toBe(['hero:10', 'services:20', 'about:30', 'contact:40', 'social:50']);

    $this->put(route('websites.sections.position', [$website, editedSection($website, 'hero')]), ['direction' => 'down'])
        ->assertRedirect()
        ->assertSessionHas('status', __('editor.status.moved', ['section' => __('sections.types.hero'), 'position' => 2, 'total' => 5]));

    expect(sectionOrder($website))->toBe(['services:10', 'hero:20', 'about:30', 'contact:40', 'social:50']);
});

it('leaves the order as it is when the first section moves up or the last moves down', function (string $type, string $direction): void {
    $website = editedWebsite();

    $this->putJson(route('websites.sections.position', [$website, editedSection($website, $type)]), ['direction' => $direction])
        ->assertOk();

    expect(sectionOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50']);
})->with([
    'first up' => ['hero', 'up'],
    'last down' => ['social', 'down'],
]);

it('rejects a move without a valid direction', function (): void {
    $website = editedWebsite();

    $this->putJson(route('websites.sections.position', [$website, editedSection($website, 'about')]), ['direction' => 'left'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['direction']);
});

it('duplicates a section right after the original with the same content and settings', function (): void {
    $website = editedWebsite();
    $about = editedSection($website, 'about');
    $this->putJson(route('websites.sections.update', [$website, $about]), ['is_visible' => '0', 'settings' => ['in_menu' => '0']])->assertOk();

    $response = $this->postJson(route('websites.sections.copy', [$website, $about]))
        ->assertCreated()
        ->assertJsonPath('data.type', 'about')
        ->assertJsonPath('data.sort_order', 30)
        ->assertJsonPath('data.is_visible', false)
        ->assertJsonPath('data.in_menu', false);

    $copy = inEditorWorkspace(fn (): PageSection => PageSection::query()->findOrFail($response->json('data.id')));
    expect($copy->id)->not->toBe($about->id)
        ->and($copy->content)->toBe($about->fresh()->content)
        ->and($copy->settings)->toBe(['in_menu' => false])
        ->and(sectionOrder($website))->toBe(['hero:10', 'about:20', 'about:30', 'services:40', 'contact:50', 'social:60']);
});

it('selects the copy after duplicating without JavaScript', function (): void {
    $website = editedWebsite();

    $response = $this->post(route('websites.sections.copy', [$website, editedSection($website, 'services')]));

    $response->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => editedSection($website, 'services', 1)->id, 'panel' => 'sections']))
        ->assertSessionHas('status', __('editor.status.duplicated', ['section' => __('sections.types.services').': '.__('sections.defaults.services.title', [], 'ar')]));
});

it('deletes a section and closes the gap it leaves', function (): void {
    $website = editedWebsite();

    $this->deleteJson(route('websites.sections.destroy', [$website, editedSection($website, 'about')]))->assertNoContent();

    expect(sectionOrder($website))->toBe(['hero:10', 'services:20', 'contact:30', 'social:40']);

    $this->delete(route('websites.sections.destroy', [$website, editedSection($website, 'hero')]))
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'panel' => 'sections']))
        ->assertSessionHas('status', __('editor.status.deleted', ['section' => __('sections.types.hero')]));

    expect(sectionOrder($website))->toBe(['services:10', 'contact:20', 'social:30']);
});

it('answers 404 for a section that belongs to another website', function (string $method, string $route, array $data): void {
    $website = editedWebsite();
    $otherHero = inEditorWorkspace(fn (): PageSection => PageSection::factory()->create());
    $stored = $otherHero->fresh()->only(['content', 'is_visible', 'sort_order']);

    $this->json($method, route($route, [$website, $otherHero]), $data)->assertNotFound();

    expect(inEditorWorkspace(fn (): int => PageSection::query()->where('website_id', $otherHero->website_id)->count()))->toBe(1)
        ->and($otherHero->fresh()->only(['content', 'is_visible', 'sort_order']))->toBe($stored)
        ->and(sectionOrder($website))->toHaveCount(5);
})->with([
    'update' => ['PUT', 'websites.sections.update', ['is_visible' => '0']],
    'delete' => ['DELETE', 'websites.sections.destroy', []],
    'move' => ['PUT', 'websites.sections.position', ['direction' => 'down']],
    'duplicate' => ['POST', 'websites.sections.copy', []],
]);

it('keeps the editor and its writes inside the workspace', function (): void {
    workspaceIsolation(fn (): PageSection => PageSection::factory()->create())
        ->view(fn (PageSection $section): string => route('websites.sections.index', ['website' => $section->website_id]))
        ->update(fn (PageSection $section): string => route('websites.sections.update', [$section->website_id, $section]), ['is_visible' => '0'])
        ->update(fn (PageSection $section): string => route('websites.sections.position', [$section->website_id, $section]), ['direction' => 'down'])
        ->update(fn (PageSection $section): string => route('websites.sections.copy', [$section->website_id, $section]), [], 'POST')
        ->update(fn (PageSection $section): string => route('websites.sections.store', ['website' => $section->website_id]), ['type' => 'about', 'variant' => 'text'], 'POST')
        ->delete(fn (PageSection $section): string => route('websites.sections.destroy', [$section->website_id, $section]))
        ->assert();
});
