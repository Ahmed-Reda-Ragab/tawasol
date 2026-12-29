<?php

declare(strict_types=1);

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\SectionRevision;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionHistory;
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
function undoInWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset: hero, about, services, contact and social, in that order.
 */
function undoWebsite(): Website
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => 'freelancer']);

    return undoInWorkspace(fn (): Website => Website::query()->sole());
}

function undoSection(Website $website, string $type, int $nth = 0): PageSection
{
    return undoInWorkspace(fn (): PageSection => PageSection::query()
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
function undoOrder(Website $website): array
{
    return undoInWorkspace(fn (): array => PageSection::query()
        ->where('website_id', $website->id)
        ->orderBy('sort_order')
        ->get()
        ->map(fn (PageSection $section): string => "{$section->type}:{$section->sort_order}")
        ->all());
}

function undoRevisions(): int
{
    return undoInWorkspace(fn (): int => SectionRevision::query()->count());
}

/**
 * About content for both languages.
 *
 * @return array<string, array<string, string>>
 */
function undoAbout(string $title): array
{
    return ['ar' => ['title' => 'من أنا', 'body' => '<p>مصممة</p>'], 'en' => ['title' => $title, 'body' => '<p>Designer</p>']];
}

it('takes back the last saved change to a section\'s content and look', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $before = $about->only(['content', 'variant', 'settings']);

    $this->putJson(route('websites.sections.update', [$website, $about]), [
        'content' => undoAbout('Who I am'),
        'variant' => 'image',
        'settings' => ['tone' => 'brand', 'in_menu' => '0'],
    ])->assertOk();

    $this->post(route('websites.undo.store', $website))
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $about->id, 'panel' => 'form']))
        ->assertSessionHas('status', __('editor.undo.done.updated', ['section' => __('sections.types.about').': '.$before['content']['ar']['title']]));

    expect($about->fresh()->only(['content', 'variant', 'settings']))->toEqual($before)
        ->and(undoRevisions())->toBe(0);
});

it('takes back a burst of autosaves of one section in one step, and later saves in steps of their own', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $original = $about->content;

    $this->putJson(route('websites.sections.update', [$website, $about]), ['content' => undoAbout('Who')])->assertOk();
    $this->travel(10)->seconds();
    $this->putJson(route('websites.sections.update', [$website, $about]), ['content' => undoAbout('Who I am')])->assertOk();
    $this->travel(SectionHistory::MERGE_SECONDS)->seconds();
    $this->putJson(route('websites.sections.update', [$website, $about]), ['content' => undoAbout('Who I am, today')])->assertOk();

    expect(undoRevisions())->toBe(2);

    $this->postJson(route('websites.undo.store', $website))->assertOk()->assertJsonPath('data.change', 'updated');
    expect($about->fresh()->content['en']['title'])->toBe('Who I am');

    $this->postJson(route('websites.undo.store', $website))->assertOk();
    expect($about->fresh()->content)->toEqual($original);
});

it('does not remember a save that changes nothing', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');

    $this->putJson(route('websites.sections.update', [$website, $about]), ['variant' => $about->variant])->assertOk();

    expect(undoRevisions())->toBe(0);
});

it('takes back hiding and showing a section', function (): void {
    $website = undoWebsite();
    $hero = undoSection($website, 'hero');
    $name = __('sections.types.hero');

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])->assertOk();
    $this->postJson(route('websites.undo.store', $website))
        ->assertOk()
        ->assertJsonPath('data.change', 'visibility')
        ->assertJsonPath('data.message', fn (string $message): bool => str_starts_with($message, mb_substr(__('editor.undo.done.shown', ['section' => $name]), 0, 3)));
    expect($hero->fresh()->is_visible)->toBeTrue();

    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])->assertOk();
    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '1'])->assertOk();
    $this->post(route('websites.undo.store', $website))->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $hero->id, 'panel' => 'sections']));
    expect($hero->fresh()->is_visible)->toBeFalse();
});

it('takes back a move', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');

    $this->putJson(route('websites.sections.position', [$website, $about]), ['direction' => 'down'])->assertOk();
    expect(undoOrder($website))->toBe(['hero:10', 'services:20', 'about:30', 'contact:40', 'social:50']);

    $this->postJson(route('websites.undo.store', $website))->assertOk()->assertJsonPath('data.change', 'moved');

    expect(undoOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50']);
});

it('does not remember a move past either end', function (): void {
    $website = undoWebsite();

    $this->putJson(route('websites.sections.position', [$website, undoSection($website, 'hero')]), ['direction' => 'up'])->assertOk();

    expect(undoRevisions())->toBe(0);
});

it('puts a deleted section back under its own id, in its place, with its content and settings', function (): void {
    $website = undoWebsite();
    $services = undoSection($website, 'services');
    $this->putJson(route('websites.sections.update', [$website, $services]), ['is_visible' => '0'])->assertOk();
    $stored = $services->fresh()->only(['id', 'type', 'variant', 'schema_version', 'content', 'binding', 'settings', 'is_visible', 'page_id']);

    $this->delete(route('websites.sections.destroy', [$website, $services]))->assertRedirect();
    expect(undoOrder($website))->toBe(['hero:10', 'about:20', 'contact:30', 'social:40']);

    $this->post(route('websites.undo.store', $website))
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $services->id, 'panel' => 'sections']))
        ->assertSessionHas('status');

    $restored = PageSection::withoutWorkspaceScope()->findOrFail($services->id);
    expect($restored->only(array_keys($stored)))->toEqual($stored)
        ->and($restored->workspace_id)->toBe($this->workspace->id)
        ->and(undoOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50']);
});

it('deletes again a section that was added or copied, and keeps the section that was selected', function (string $how): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $hero = undoSection($website, 'hero');

    if ($how === 'added') {
        $this->postJson(route('websites.sections.store', $website), ['type' => 'faq', 'variant' => 'accordion', 'after' => $about->id])->assertCreated();
    } else {
        $this->postJson(route('websites.sections.copy', [$website, $about]))->assertCreated();
    }

    expect(undoOrder($website))->toHaveCount(6);

    $this->post(route('websites.undo.store', $website), ['section' => $hero->id])
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'section' => $hero->id, 'panel' => 'sections']))
        ->assertSessionHas('status');

    expect(undoOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50']);
})->with(['added', 'duplicated']);

it('steps back through several changes, newest first', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $original = $about->content;

    $this->putJson(route('websites.sections.update', [$website, $about]), ['content' => undoAbout('Who I am')])->assertOk();
    $this->putJson(route('websites.sections.position', [$website, $about]), ['direction' => 'up'])->assertOk();
    $this->delete(route('websites.sections.destroy', [$website, $about]))->assertRedirect();

    foreach (['removed', 'moved', 'updated'] as $change) {
        $this->postJson(route('websites.undo.store', $website))->assertOk()->assertJsonPath('data.change', $change);
    }

    expect(undoOrder($website))->toBe(['hero:10', 'about:20', 'services:30', 'contact:40', 'social:50'])
        ->and($about->fresh()->content)->toEqual($original);

    $this->postJson(route('websites.undo.store', $website))
        ->assertConflict()
        ->assertJsonPath('message', __('editor.undo.empty'));
});

it('says so when there is nothing to undo', function (): void {
    $website = undoWebsite();

    $this->post(route('websites.undo.store', $website))
        ->assertRedirect(route('websites.sections.index', ['website' => $website, 'panel' => 'sections']))
        ->assertSessionHas('error', __('editor.undo.empty'));
});

it('forgets a change that no longer fits the page', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $this->putJson(route('websites.sections.update', [$website, $about]), ['content' => undoAbout('Who I am')])->assertOk();
    undoInWorkspace(fn (): ?bool => $about->delete());

    $this->postJson(route('websites.undo.store', $website))
        ->assertConflict()
        ->assertJsonPath('message', __('editor.undo.stale'));

    expect(undoRevisions())->toBe(0);
});

it('keeps only the newest changes of a website', function (): void {
    $website = undoWebsite();
    $hero = undoSection($website, 'hero');

    for ($change = 0; $change < SectionHistory::KEEP + 3; $change++) {
        $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => $change % 2 === 0 ? '0' : '1'])->assertOk();
    }

    expect(undoRevisions())->toBe(SectionHistory::KEEP);
});

it('shows what Undo would take back in the editor, and a disabled button when nothing', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');

    $this->get(route('websites.sections.index', $website))
        ->assertOk()
        ->assertSee('id="editor-undo-form"', false)
        ->assertSee('action="'.route('websites.undo.store', $website).'"', false)
        ->assertSee('aria-label="'.__('editor.undo.nothing').'"', false)
        ->assertSee('aria-keyshortcuts="Control+Z Meta+Z"', false)
        ->assertSee('disabled', false);

    $this->putJson(route('websites.sections.position', [$website, $about]), ['direction' => 'down'])->assertOk();

    $label = e(__('editor.undo.labels.moved', ['section' => __('sections.types.about').': '.$about->content['ar']['title']]));
    $html = (string) $this->get(route('websites.sections.index', $website))->assertOk()->getContent();

    expect($html)->toContain('aria-label="'.$label.'"')
        ->and($html)->toMatch('/<button[^>]*aria-label="'.preg_quote($label, '/').'"(?![^>]*disabled)[^>]*>/');
});

it('keeps undo inside the workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->view(fn (Website $website): string => route('websites.sections.index', $website))
        ->update(fn (Website $website): string => route('websites.undo.store', $website), [], 'POST')
        ->assert();
});

it('never takes back another workspace\'s change', function (): void {
    $website = undoWebsite();
    $about = undoSection($website, 'about');
    $this->putJson(route('websites.sections.position', [$website, $about]), ['direction' => 'down'])->assertOk();

    $outsider = Workspace::factory()->create();
    $this->actingAs($outsider->owner)->post(route('websites.undo.store', $website))->assertNotFound();

    expect(undoRevisions())->toBe(1)
        ->and(undoOrder($website))->toBe(['hero:10', 'services:20', 'about:30', 'contact:40', 'social:50']);
});

it('sends guests to the sign-in page', function (): void {
    $website = undoWebsite();
    auth()->logout();

    $this->post(route('websites.undo.store', $website))->assertRedirect(route('login'));
});
