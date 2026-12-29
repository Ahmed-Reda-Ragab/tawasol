<?php

declare(strict_types=1);

use App\Modules\Profile\Models\Experience;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/*
 * Choosing what a profile section shows in the editor (P2-04): every item or only the
 * chosen ones, and how many at most, stored as the section's binding.
 */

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
function inProfileEditorWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset with an experience section added at the end,
 * both through the dashboard.
 *
 * @return array{0: Website, 1: PageSection}
 */
function profileEditorWebsite(): array
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => 'freelancer']);
    $website = inProfileEditorWorkspace(fn (): Website => Website::query()->sole());
    test()->postJson(route('websites.sections.store', $website), ['type' => 'experience', 'variant' => 'timeline'])->assertCreated();

    return [$website, inProfileEditorWorkspace(fn (): PageSection => PageSection::query()->where('website_id', $website->id)->where('type', 'experience')->sole())];
}

/**
 * Jobs in the test's profile, by role.
 *
 * @return array<string, string> role => id
 */
function profileEditorJobs(string ...$roles): array
{
    return inProfileEditorWorkspace(fn (): array => collect($roles)->mapWithKeys(fn (string $role, int $position): array => [
        $role => Experience::factory()->onlyIn('en')->create(['role' => ['en' => $role], 'sort_order' => $position + 1])->id,
    ])->all());
}

it('adds a profile section that shows every item, up to its default limit', function (): void {
    [, $section] = profileEditorWebsite();

    expect($section->binding)->toEqual(['source' => 'profile.experience', 'ids' => null, 'limit' => 6]);
});

it('offers the profile items to choose from, with a link to the list in the profile', function (): void {
    $jobs = profileEditorJobs('Designer', 'Illustrator');
    [$website, $section] = profileEditorWebsite();

    $this->get(route('websites.sections.index', ['website' => $website, 'section' => $section->id]))
        ->assertOk()
        ->assertSee('data-items-chooser', false)
        ->assertSee('name="binding[mode]" value="all"', false)
        ->assertSee('name="binding[ids][]" value="'.$jobs['Designer'].'"', false)
        ->assertSee('name="binding[ids][]" value="'.$jobs['Illustrator'].'"', false)
        ->assertSee('name="binding[limit]"', false)
        ->assertSeeInOrder(['Designer', 'Illustrator'])
        ->assertSee(route('profile.experience.index'), false);
});

it('says the profile list is empty and keeps showing every item', function (): void {
    [$website, $section] = profileEditorWebsite();

    $this->get(route('websites.sections.index', ['website' => $website, 'section' => $section->id]))
        ->assertOk()
        ->assertSee(__('editor.binding.empty'))
        ->assertSee('<input type="hidden" name="binding[mode]" value="all">', false)
        ->assertDontSee('name="binding[ids][]"', false)
        ->assertSee(route('profile.experience.index'), false);
});

it('marks the chosen items when the editor opens again', function (): void {
    $jobs = profileEditorJobs('Designer', 'Illustrator');
    [$website, $section] = profileEditorWebsite();
    $section->update(['binding' => ['source' => 'profile.experience', 'ids' => [$jobs['Illustrator']], 'limit' => 4]]);

    $html = $this->get(route('websites.sections.index', ['website' => $website, 'section' => $section->id]))->assertOk()->getContent();

    expect($html)->toMatch('/value="chosen"[^>]*checked/')
        ->toMatch('/value="'.$jobs['Illustrator'].'"[^>]*checked/')
        ->not->toMatch('/value="'.$jobs['Designer'].'"[^>]*checked/')
        ->toContain('value="4"');
});

it('saves the chosen items and the limit with the content', function (): void {
    $jobs = profileEditorJobs('Designer', 'Art director', 'Illustrator');
    [$website, $section] = profileEditorWebsite();

    $this->putJson(route('websites.sections.update', [$website, $section]), [
        'content' => ['ar' => ['title' => 'خبراتي', 'intro' => ''], 'en' => ['title' => 'My experience', 'intro' => '']],
        'binding' => ['mode' => 'chosen', 'ids' => [$jobs['Illustrator'], $jobs['Designer']], 'limit' => '3'],
    ])->assertOk();

    $section = $section->fresh();

    expect($section->binding)->toEqual(['source' => 'profile.experience', 'ids' => [$jobs['Illustrator'], $jobs['Designer']], 'limit' => 3])
        ->and($section->contentFor('en')['title'])->toBe('My experience');
});

it('forgets the chosen items when the owner shows every item again', function (): void {
    $jobs = profileEditorJobs('Designer');
    [$website, $section] = profileEditorWebsite();
    $section->update(['binding' => ['source' => 'profile.experience', 'ids' => [$jobs['Designer']], 'limit' => 6]]);

    $this->putJson(route('websites.sections.update', [$website, $section]), [
        'binding' => ['mode' => 'all', 'ids' => [$jobs['Designer']], 'limit' => 12],
    ])->assertOk();

    expect($section->fresh()->binding)->toEqual(['source' => 'profile.experience', 'ids' => null, 'limit' => 12]);
});

it('keeps the stored choice when only the content is saved', function (): void {
    $jobs = profileEditorJobs('Designer');
    [$website, $section] = profileEditorWebsite();
    $binding = ['source' => 'profile.experience', 'ids' => [$jobs['Designer']], 'limit' => 2];
    $section->update(['binding' => $binding]);

    $this->putJson(route('websites.sections.update', [$website, $section]), [
        'content' => ['ar' => ['title' => 'خبراتي'], 'en' => ['title' => 'My experience']],
    ])->assertOk();

    expect($section->fresh()->binding)->toEqual($binding);
});

it('refuses a choice it cannot show', function (Closure $binding, string $error): void {
    $jobs = profileEditorJobs('Designer');
    [$website, $section] = profileEditorWebsite();

    $this->putJson(route('websites.sections.update', [$website, $section]), ['binding' => $binding($jobs)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$error]);

    expect($section->fresh()->binding)->toEqual(['source' => 'profile.experience', 'ids' => null, 'limit' => 6]);
})->with([
    'chosen without any item' => [fn (array $jobs): array => ['mode' => 'chosen', 'limit' => 6], 'binding.ids'],
    'an unknown item' => [fn (array $jobs): array => ['mode' => 'chosen', 'ids' => ['01JUNKNOWN0000000000000000'], 'limit' => 6], 'binding.ids.0'],
    'the same item twice' => [fn (array $jobs): array => ['mode' => 'chosen', 'ids' => [$jobs['Designer'], $jobs['Designer']], 'limit' => 6], 'binding.ids.0'],
    'an unknown mode' => [fn (array $jobs): array => ['mode' => 'some', 'limit' => 6], 'binding.mode'],
    'no mode' => [fn (array $jobs): array => ['limit' => 6], 'binding.mode'],
    'a limit of 0' => [fn (array $jobs): array => ['mode' => 'all', 'limit' => 0], 'binding.limit'],
    'a limit over 24' => [fn (array $jobs): array => ['mode' => 'all', 'limit' => 25], 'binding.limit'],
    'a limit that is not a number' => [fn (array $jobs): array => ['mode' => 'all', 'limit' => 'many'], 'binding.limit'],
]);

it('asks for at least one item in words the owner understands', function (): void {
    profileEditorJobs('Designer');
    [$website, $section] = profileEditorWebsite();

    $this->putJson(route('websites.sections.update', [$website, $section]), ['binding' => ['mode' => 'chosen', 'limit' => 6]])
        ->assertJsonValidationErrors(['binding.ids' => __('editor.binding.choose_one')]);
});

it('refuses an item from another workspace\'s profile', function (): void {
    [$website, $section] = profileEditorWebsite();
    $other = Workspace::factory()->create();
    $foreign = app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): Experience => Experience::factory()->create());

    $this->putJson(route('websites.sections.update', [$website, $section]), ['binding' => ['mode' => 'chosen', 'ids' => [$foreign->id], 'limit' => 6]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['binding.ids.0']);
});

it('refuses a binding for a section that does not list profile items', function (): void {
    [$website] = profileEditorWebsite();
    $about = inProfileEditorWorkspace(fn (): PageSection => PageSection::query()->where('website_id', $website->id)->where('type', 'about')->sole());

    $this->putJson(route('websites.sections.update', [$website, $about]), ['binding' => ['mode' => 'all', 'limit' => 6]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['binding']);
});

it('draws its own wireframe for the timeline, chips and bars layouts', function (string $variant): void {
    $generic = view('websites.editor.wireframe', ['variant' => 'a-layout-without-a-shape'])->render();

    expect(view('websites.editor.wireframe', ['variant' => $variant])->render())->not->toBe($generic);
})->with(['timeline', 'chips', 'bars']);
