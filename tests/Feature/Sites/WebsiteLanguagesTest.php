<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/*
 * The language mode of a website (P2-09): Arabic only, English only or both, and the
 * default language, switched from the website page without ever deleting content.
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
function inLanguagesWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset in $languages, created through the dashboard, with a profile.
 */
function languagesWebsite(string $languages = 'ar_en'): Website
{
    inLanguagesWorkspace(fn (): ProfessionalProfile => ProfessionalProfile::factory()->create());
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return inLanguagesWorkspace(fn (): Website => Website::query()->sole());
}

/**
 * The website's first section of $type, fresh from the database.
 */
function languagesSection(Website $website, string $type): PageSection
{
    return inLanguagesWorkspace(fn (): PageSection => PageSection::query()->where('website_id', $website->id)->where('type', $type)->orderBy('sort_order')->firstOrFail());
}

it('shows the language settings on the website page with the current choice', function (): void {
    $website = languagesWebsite('en_ar');

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee(__('websites.languages_settings.title'))
        ->assertSee('action="'.route('websites.languages.update', $website).'"', false)
        ->assertSee('name="languages"', false)
        ->assertSee('<option value="en_ar" selected', false)
        ->assertSeeInOrder([__('websites.languages.ar'), __('websites.languages.en'), __('websites.languages.ar_en'), __('websites.languages.en_ar')]);
});

it('turns a language off without deleting its content', function (): void {
    $website = languagesWebsite('ar_en');
    $hero = languagesSection($website, 'hero');
    inLanguagesWorkspace(fn (): bool => $hero->update(['content' => [...$hero->content, 'en' => [...$hero->content['en'], 'title' => 'Sara, brand designer']]]));
    $content = $hero->fresh()->content;
    $seo = $website->fresh()->seo;

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar'])
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status', __('websites.status_messages.languages_saved'));

    $website->refresh();

    expect($website->default_locale)->toBe(Locale::Arabic)
        ->and($website->locales)->toBe(['ar'])
        ->and($website->languages())->toBe([Locale::Arabic])
        ->and(languagesSection($website, 'hero')->content)->toEqual($content)
        ->and($website->seo)->toEqual($seo);

    $this->get(route('websites.preview', ['website' => $website, 'lang' => 'en']))
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertDontSee('Sara, brand designer');
});

it('brings a language back with the content it had', function (): void {
    $website = languagesWebsite('ar_en');
    $hero = languagesSection($website, 'hero');
    inLanguagesWorkspace(fn (): bool => $hero->update(['content' => [...$hero->content, 'en' => [...$hero->content['en'], 'title' => 'Sara, brand designer']]]));

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar']);
    $this->put(route('websites.languages.update', $website), ['languages' => 'ar_en'])->assertSessionHasNoErrors();

    expect(languagesSection($website, 'hero')->content['en']['title'])->toBe('Sara, brand designer');

    $this->get(route('websites.preview', ['website' => $website, 'lang' => 'en']))
        ->assertOk()
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertSee('Sara, brand designer');
});

it('keeps a language that is off when a section is edited in the other one', function (): void {
    $website = languagesWebsite('ar_en');
    $this->put(route('websites.languages.update', $website), ['languages' => 'ar']);
    $hero = languagesSection($website, 'hero');
    $english = $hero->content['en'];

    $this->put(route('websites.sections.update', [$website, $hero]), [
        'content' => ['ar' => ['title' => 'سارة منصور', 'subtitle' => 'مصممة هويات', 'button_label' => 'تواصل معي', 'show_photo' => '1']],
        'variant' => $hero->variant,
    ])->assertSessionHasNoErrors();

    $content = languagesSection($website, 'hero')->content;

    expect($content['ar']['subtitle'])->toBe('مصممة هويات')
        ->and($content['en'])->toEqual($english);
});

it('starts a language that is turned on from the section defaults, so nothing renders blank', function (): void {
    $website = languagesWebsite('ar');
    $hero = languagesSection($website, 'hero');
    $faq = inLanguagesWorkspace(function () use ($hero): PageSection {
        $type = app(SectionRegistry::class)->find('faq');
        $items = $type->defaults(Locale::Arabic, 'freelancer')['items'];
        $items[1]['question'] = 'كم تستغرق الهوية الكاملة؟';

        return PageSection::factory()->create([
            'page_id' => $hero->page_id,
            'type' => 'faq',
            'variant' => 'accordion',
            'content' => ['ar' => [...$type->defaults(Locale::Arabic, 'freelancer'), 'items' => $items]],
            'sort_order' => 9,
        ]);
    });

    expect($hero->content)->toHaveKeys(['ar'])->not->toHaveKey('en');

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar_en'])->assertSessionHasNoErrors();

    $website->refresh();
    $hero = languagesSection($website, 'hero');
    $faq = $faq->fresh();
    $englishFaq = app(SectionRegistry::class)->find('faq')->defaults(Locale::English, 'freelancer');

    expect($website->languages())->toBe([Locale::Arabic, Locale::English])
        ->and($hero->content['en']['button_label'])->toBe(__('presets.freelancer.sections.hero.button_label', [], 'en'))
        ->and($hero->content['en']['eyebrow'])->toBe(__('sections.defaults.hero.eyebrow', [], 'en'))
        ->and($hero->content['en']['show_photo'])->toBe($hero->content['ar']['show_photo'])
        ->and($faq->content['en']['title'])->toBe($englishFaq['title'])
        ->and($faq->content['en']['items'][0]['question'])->toBe($englishFaq['items'][0]['question'])
        ->and($faq->content['en']['items'][0]['id'])->toBe($faq->content['ar']['items'][0]['id'])
        ->and($faq->content['en']['items'][1]['question'])->toBeNull()
        ->and($faq->content['ar']['items'][1]['question'])->toBe('كم تستغرق الهوية الكاملة؟')
        ->and(inLanguagesWorkspace(fn (): array => $website->pages()->sole()->title)['en'])->toBe('Home')
        ->and($website->seo['title'])->toHaveKey('en');

    $this->get(route('websites.preview', ['website' => $website, 'lang' => 'en']))
        ->assertOk()
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertSee(__('presets.freelancer.sections.hero.button_label', [], 'en'));
});

it('makes the other language the default without touching the content', function (): void {
    $website = languagesWebsite('ar_en');
    $content = languagesSection($website, 'about')->content;

    $this->put(route('websites.languages.update', $website), ['languages' => 'en_ar'])->assertSessionHasNoErrors();

    $website->refresh();

    expect($website->default_locale)->toBe(Locale::English)
        ->and($website->locales)->toBe(['en', 'ar'])
        ->and($website->languages())->toBe([Locale::English, Locale::Arabic])
        ->and(languagesSection($website, 'about')->content)->toEqual($content);
});

it('records each change of languages, and nothing when they stay the same', function (): void {
    $website = languagesWebsite('ar');

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar']);

    expect(ProductEvent::query()->where('name', ProductEvents::WEBSITE_LANGUAGES_CHANGED)->exists())->toBeFalse();

    $this->put(route('websites.languages.update', $website), ['languages' => 'en_ar']);

    $event = ProductEvent::query()->where('name', ProductEvents::WEBSITE_LANGUAGES_CHANGED)->sole();

    expect($event->workspace_id)->toBe($website->workspace_id)
        ->and($event->user_id)->toBe($this->workspace->owner_id)
        ->and($event->properties)->toEqual(['website_id' => $website->id, 'locales' => 'en,ar', 'default_locale' => 'en', 'added' => 'en']);
});

it('rejects a language mode it does not offer and changes nothing', function (mixed $languages): void {
    $website = languagesWebsite('ar_en');

    $this->from(route('websites.show', $website))
        ->put(route('websites.languages.update', $website), ['languages' => $languages])
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHasErrors('languages');

    expect($website->fresh()->locales)->toBe(['ar', 'en']);
})->with([
    'nothing' => [null],
    'an unknown language' => ['fr'],
    'an unknown pair' => ['ar_fr'],
    'a list' => [['ar', 'en']],
]);

it('keeps the language settings inside the workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->update(fn (Website $website): string => route('websites.languages.update', $website), ['languages' => 'en'])
        ->assert();
});

it('is only for signed-in owners', function (): void {
    $website = languagesWebsite('ar_en');
    auth()->logout();

    $this->put(route('websites.languages.update', $website), ['languages' => 'en'])->assertRedirect(route('login'));

    expect($website->fresh()->locales)->toBe(['ar', 'en']);
});
