<?php

declare(strict_types=1);

use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar', 'currency' => 'EGP']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Valid answers for each step: a consultant website in Arabic and English, on the
 * Executive theme, at the address "sara-ahmed".
 *
 * @return array<string, array<string, mixed>>
 */
function onboardingAnswers(): array
{
    return [
        'language' => ['languages' => 'ar_en'],
        'preset' => ['preset' => 'consultant'],
        'profile' => [
            'name' => ['ar' => 'سارة أحمد', 'en' => 'Sara Ahmed'],
            'headline' => ['ar' => 'مستشارة تسويق للشركات الصغيرة', 'en' => 'Marketing consultant for small businesses'],
            'services' => [
                ['ar' => 'خطة تسويق', 'en' => 'Marketing plan'],
                ['ar' => 'تدريب الفرق', 'en' => ''],
                ['ar' => '', 'en' => ''],
            ],
        ],
        'theme' => ['theme' => 'executive'],
        'preview' => [],
        'publish' => ['slug' => 'sara-ahmed'],
        'share' => [],
    ];
}

/**
 * Submits one step of the wizard, with the valid answer unless others are given.
 *
 * @param  array<string, mixed>|null  $answers
 * @return TestResponse<Response>
 */
function onboardingSubmit(OnboardingStep $step, ?array $answers = null): TestResponse
{
    return test()->put(route('onboarding.update', $step), $answers ?? onboardingAnswers()[$step->value]);
}

/**
 * Answers every step before $step, so the owner stands on it.
 */
function onboardingWalkTo(OnboardingStep $step): void
{
    test()->get(route('onboarding.index'));

    foreach (OnboardingStep::cases() as $earlier) {
        if ($earlier === $step) {
            return;
        }

        onboardingSubmit($earlier)->assertSessionHasNoErrors();
    }
}

/**
 * The workspace's wizard progress with its website, read inside that workspace.
 */
function onboardingProgressOf(Workspace $workspace): ?OnboardingProgress
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): ?OnboardingProgress => OnboardingProgress::query()->with('website')->first());
}

/**
 * A website the workspace made without the wizard.
 *
 * @param  array<string, mixed>  $attributes
 */
function onboardingWebsiteIn(Workspace $workspace, array $attributes = []): Website
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): Website => Website::factory()->create($attributes));
}

/**
 * @return Collection<int, ProductEvent>
 */
function onboardingEvents(): Collection
{
    return ProductEvent::query()->where('name', 'like', 'onboarding_%')->orderBy('id')->get();
}

it('takes a new owner from sign-up into the wizard', function (): void {
    auth()->logout();

    $this->post(route('register.store'), [
        'name' => 'Sara Ahmed',
        'email' => 'sara@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
    ])->assertRedirect('/onboarding');

    $this->get('/onboarding')->assertRedirect(route('onboarding.show', 'language'));
    $this->get(route('onboarding.show', 'language'))
        ->assertOk()
        ->assertSeeText(__('onboarding.steps.language.title'))
        ->assertSee('name="languages"', false)
        ->assertSeeText(__('onboarding.skip'));
});

it('opens on the first step with the workspace language chosen, and records the start once', function (): void {
    $this->get(route('onboarding.index'))->assertRedirect(route('onboarding.show', 'language'));
    $this->get(route('onboarding.show', 'language'))
        ->assertOk()
        ->assertSee('value="ar" checked', false)
        ->assertSee('aria-current="step"', false);
    $this->get(route('onboarding.index'));

    expect(onboardingProgressOf($this->workspace)?->step)->toBe(OnboardingStep::Language)
        ->and(onboardingEvents()->pluck('name')->all())->toBe(['onboarding_started']);
});

it('validates each step and keeps the owner on it', function (OnboardingStep $step, array $answers, array $errors): void {
    onboardingWalkTo($step);

    $this->from(route('onboarding.show', $step))
        ->put(route('onboarding.update', $step), $answers)
        ->assertRedirect(route('onboarding.show', $step))
        ->assertSessionHasErrors($errors);

    expect(onboardingProgressOf($this->workspace)?->step)->toBe($step)
        ->and(onboardingEvents()->filter(fn (ProductEvent $event): bool => ($event->properties['step'] ?? null) === $step->value))->toBeEmpty();
})->with([
    'no language' => [OnboardingStep::Language, [], ['languages']],
    'an unknown language' => [OnboardingStep::Language, ['languages' => 'fr'], ['languages']],
    'no preset' => [OnboardingStep::Preset, [], ['preset']],
    'an unknown preset' => [OnboardingStep::Preset, ['preset' => 'astronaut'], ['preset']],
    'no name in the first language' => [OnboardingStep::Profile, ['name' => ['en' => 'Sara'], 'headline' => ['ar' => 'مستشارة']], ['name.ar']],
    'no headline' => [OnboardingStep::Profile, ['name' => ['ar' => 'سارة']], ['headline.ar']],
    'a name too long' => [OnboardingStep::Profile, ['name' => ['ar' => str_repeat('س', 121)], 'headline' => ['ar' => 'مستشارة']], ['name.ar']],
    'four services' => [OnboardingStep::Profile, ['name' => ['ar' => 'سارة'], 'headline' => ['ar' => 'مستشارة'], 'services' => [['ar' => 'أ'], ['ar' => 'ب'], ['ar' => 'ج'], ['ar' => 'د']]], ['services']],
    'a service named only in English' => [OnboardingStep::Profile, ['name' => ['ar' => 'سارة'], 'headline' => ['ar' => 'مستشارة'], 'services' => [['en' => 'Coaching']]], ['services.0.ar']],
    'no theme' => [OnboardingStep::Theme, [], ['theme']],
    'an unknown theme' => [OnboardingStep::Theme, ['theme' => 'techno'], ['theme']],
    'no address' => [OnboardingStep::Publish, [], ['slug']],
    'a reserved address' => [OnboardingStep::Publish, ['slug' => 'admin'], ['slug']],
    'an address with spaces' => [OnboardingStep::Publish, ['slug' => 'sara ahmed'], ['slug']],
]);

it('refuses an address another website has', function (): void {
    onboardingWebsiteIn(Workspace::factory()->create(), ['slug' => 'sara-ahmed']);
    onboardingWalkTo(OnboardingStep::Publish);

    onboardingSubmit(OnboardingStep::Publish)->assertSessionHasErrors('slug');

    expect(onboardingProgressOf($this->workspace)?->website?->isLive())->toBeFalse();
});

it('resumes where the owner stopped and does not open the steps ahead', function (): void {
    onboardingWalkTo(OnboardingStep::Profile);

    $this->get(route('onboarding.index'))->assertRedirect(route('onboarding.show', 'profile'));
    $this->get(route('onboarding.show', 'profile'))
        ->assertOk()
        ->assertSeeText(__('onboarding.steps.profile.title'))
        ->assertSee('value="'.e($this->workspace->owner->name).'"', false)
        ->assertSee('href="'.route('onboarding.show', 'preset').'"', false);
    $this->get(route('onboarding.show', 'theme'))->assertRedirect(route('onboarding.show', 'profile'));
    $this->get(route('onboarding.show', 'share'))->assertRedirect(route('onboarding.show', 'profile'));
    onboardingSubmit(OnboardingStep::Publish)->assertRedirect(route('onboarding.show', 'profile'));

    $this->get(route('onboarding.show', 'language'))->assertOk()->assertSee('value="ar_en" checked', false);
    $this->get(route('onboarding.show', 'preset'))->assertOk()->assertSee('value="consultant" checked', false);

    expect(Website::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('starts again from the language step when the owner changes the language', function (): void {
    onboardingWalkTo(OnboardingStep::Profile);

    onboardingSubmit(OnboardingStep::Language, ['languages' => 'en'])->assertRedirect(route('onboarding.show', 'preset'));

    expect(onboardingProgressOf($this->workspace)?->step)->toBe(OnboardingStep::Preset);
    $this->get(route('onboarding.show', 'profile'))->assertRedirect(route('onboarding.show', 'preset'));
});

it('suggests the theme of the chosen profession', function (): void {
    onboardingWalkTo(OnboardingStep::Theme);

    $this->get(route('onboarding.show', 'theme'))
        ->assertOk()
        ->assertSee('value="minimal" checked', false)
        ->assertSeeText(__('onboarding.theme.suggested'))
        ->assertSeeText(__('onboarding.steps.theme.submit'));
});

it('builds, publishes and shares the website, then hands over to the website page', function (): void {
    onboardingWalkTo(OnboardingStep::Theme);

    onboardingSubmit(OnboardingStep::Theme)->assertRedirect(route('onboarding.show', 'preview'));
    $this->get(route('onboarding.show', 'preview'))->assertOk()->assertSee('embed=1', false);
    onboardingSubmit(OnboardingStep::Preview)->assertRedirect(route('onboarding.show', 'publish'));
    $this->get(route('onboarding.show', 'publish'))->assertOk()->assertSee('value="sara-ahmed"', false);
    onboardingSubmit(OnboardingStep::Publish)->assertSessionHasNoErrors()->assertRedirect(route('onboarding.show', 'share'));
    $website = Website::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->sole();
    $this->get(route('onboarding.show', 'share'))
        ->assertOk()
        ->assertSee('value="'.SiteAddress::url('sara-ahmed').'"', false)
        ->assertSee(e(route('websites.qr-code.show', ['website' => $website, 'format' => 'png'])), false)
        ->assertSee('https://wa.me/?text=', false);

    onboardingSubmit(OnboardingStep::Share)
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('status', __('onboarding.status.finished'));

    $profile = ProfessionalProfile::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->sole();
    $services = Service::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->orderBy('sort_order')->get();
    $website->refresh();

    expect($profile->getTranslations('name'))->toEqual(['ar' => 'سارة أحمد', 'en' => 'Sara Ahmed'])
        ->and($profile->getTranslations('headline'))->toEqual(['ar' => 'مستشارة تسويق للشركات الصغيرة', 'en' => 'Marketing consultant for small businesses'])
        ->and($services->map(fn (Service $service): array => $service->getTranslations('name'))->all())->toEqual([
            ['ar' => 'خطة تسويق', 'en' => 'Marketing plan'],
            ['ar' => 'تدريب الفرق'],
        ])
        ->and($services->every(fn (Service $service): bool => $service->is_active && $service->price_type === PriceType::OnRequest && $service->currency === 'EGP'))->toBeTrue()
        ->and($website->preset_key)->toBe('consultant')
        ->and($website->template_key)->toBe('executive')
        ->and($website->default_locale->value)->toBe('ar')
        ->and($website->locales)->toEqual(['ar', 'en'])
        ->and($website->slug)->toBe('sara-ahmed')
        ->and($website->status)->toBe(WebsiteStatus::Published)
        ->and($website->isLive())->toBeTrue()
        ->and($website->name)->toBe('سارة أحمد')
        ->and(PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->orderBy('sort_order')->pluck('type')->all())
        ->toBe(['hero', 'about', 'services', 'process', 'testimonials', 'faq', 'consultation', 'contact'])
        ->and(onboardingProgressOf($this->workspace)?->completed_at)->not->toBeNull();

    $this->get(route('onboarding.index'))->assertRedirect(route('websites.show', $website));
    $this->get(route('onboarding.show', 'language'))->assertRedirect(route('websites.show', $website));
    $this->get(route('dashboard'))->assertOk()->assertDontSeeText(__('onboarding.dashboard.continue_title'));
});

it('records every step and the finish as product events', function (): void {
    onboardingWalkTo(OnboardingStep::Share);
    onboardingSubmit(OnboardingStep::Share);

    $events = onboardingEvents()->values();
    $websiteId = onboardingProgressOf($this->workspace)?->website_id;

    expect($events->pluck('name')->all())->toBe([
        'onboarding_started',
        ...array_fill(0, 7, 'onboarding_step_completed'),
        'onboarding_completed',
    ])
        ->and($events->where('name', 'onboarding_step_completed')->map(fn (ProductEvent $event): mixed => $event->properties['step'] ?? null)->values()->all())
        ->toBe(['language', 'preset', 'profile', 'theme', 'preview', 'publish', 'share'])
        ->and($events[1]->properties)->toMatchArray(['languages' => 'ar_en'])
        ->and($events[2]->properties)->toMatchArray(['preset' => 'consultant'])
        ->and($events[3]->properties)->toMatchArray(['services' => 2])
        ->and($events[4]->properties)->toMatchArray(['theme' => 'executive', 'website_id' => $websiteId])
        ->and($events->last()?->properties)->toEqual(['website_id' => $websiteId, 'preset' => 'consultant', 'theme' => 'executive', 'languages' => 'ar_en'])
        ->and($events->every(fn (ProductEvent $event): bool => $event->workspace_id === $this->workspace->id))->toBeTrue();
});

it('locks the language and the profession once the website is built, and changes only its theme after', function (): void {
    onboardingWalkTo(OnboardingStep::Preview);
    $websiteId = onboardingProgressOf($this->workspace)?->website_id;

    $this->get(route('onboarding.show', 'language'))->assertRedirect(route('onboarding.show', 'preview'));
    onboardingSubmit(OnboardingStep::Preset, ['preset' => 'cv'])->assertRedirect(route('onboarding.show', 'preview'));
    $this->get(route('onboarding.show', 'theme'))->assertOk()->assertSeeText(__('onboarding.steps.theme.submit_again'));
    onboardingSubmit(OnboardingStep::Theme, ['theme' => 'modern'])->assertRedirect(route('onboarding.show', 'preview'));

    expect(Website::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->sole()->only(['id', 'template_key', 'preset_key']))
        ->toBe(['id' => $websiteId, 'template_key' => 'modern', 'preset_key' => 'consultant']);
});

it('renames the services it made when the owner goes back to the profile step', function (): void {
    onboardingWalkTo(OnboardingStep::Theme);
    $first = Service::withoutWorkspaceScope()->orderBy('sort_order')->pluck('id')->all();

    $this->get(route('onboarding.show', 'profile'))->assertOk()->assertSee('value="Marketing plan"', false);
    onboardingSubmit(OnboardingStep::Profile, [
        ...onboardingAnswers()['profile'],
        'services' => [['ar' => 'استشارة تسويقية', 'en' => 'Marketing advice']],
    ])->assertRedirect(route('onboarding.show', 'theme'));

    $services = Service::withoutWorkspaceScope()->orderBy('sort_order')->get();

    expect($services->pluck('id')->all())->toBe([$first[0]])
        ->and($services[0]->getTranslations('name'))->toEqual(['ar' => 'استشارة تسويقية', 'en' => 'Marketing advice'])
        ->and(Service::withoutWorkspaceScope()->onlyTrashed()->pluck('id')->all())->toBe([$first[1]])
        ->and(ProfessionalProfile::withoutWorkspaceScope()->count())->toBe(1);
});

it('does not publish for an owner whose email is not verified', function (): void {
    $this->workspace->owner->forceFill(['email_verified_at' => null])->save();
    onboardingWalkTo(OnboardingStep::Publish);

    $this->get(route('onboarding.show', 'publish'))
        ->assertOk()
        ->assertSee('data-check="email_unverified"', false)
        ->assertSee('type="submit" disabled="disabled"', false);
    onboardingSubmit(OnboardingStep::Publish)
        ->assertRedirect(route('onboarding.show', 'publish'))
        ->assertSessionHas('error');

    $progress = onboardingProgressOf($this->workspace);

    expect($progress?->step)->toBe(OnboardingStep::Publish)
        ->and($progress?->website?->isLive())->toBeFalse()
        ->and(onboardingEvents()->filter(fn (ProductEvent $event): bool => ($event->properties['step'] ?? null) === 'publish'))->toBeEmpty();
});

it('lets the owner skip to the dashboard at any step and continue later', function (OnboardingStep $step): void {
    onboardingWalkTo($step);

    $this->delete(route('onboarding.destroy'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', __('onboarding.status.skipped'));

    $progress = onboardingProgressOf($this->workspace);

    expect($progress?->skipped_at)->not->toBeNull()
        ->and($progress?->step)->toBe($step)
        ->and(onboardingEvents()->where('name', 'onboarding_skipped')->sole()->properties)->toMatchArray(['step' => $step->value]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText(__('onboarding.dashboard.continue_title'))
        ->assertSeeText(__('onboarding.dashboard.continue_description', ['number' => $step->number(), 'count' => 7, 'step' => $step->label()]))
        ->assertSee(route('onboarding.index'), false);
    $this->get(route('onboarding.index'))->assertRedirect(route('onboarding.show', $step));
})->with([
    'the first step' => [OnboardingStep::Language],
    'the profile' => [OnboardingStep::Profile],
    'publishing' => [OnboardingStep::Publish],
]);

it('invites a workspace without a website from the dashboard', function (): void {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText(__('onboarding.dashboard.title'))
        ->assertSeeText(__('onboarding.dashboard.start'))
        ->assertSee(route('onboarding.index'), false);

    expect(onboardingProgressOf($this->workspace))->toBeNull();
});

it('is not for a workspace that already has a website', function (): void {
    onboardingWebsiteIn($this->workspace);

    $this->get(route('dashboard'))->assertOk()->assertDontSeeText(__('onboarding.dashboard.title'));
    $this->get(route('onboarding.index'))->assertRedirect(route('websites.index'));
    $this->get(route('onboarding.show', 'language'))->assertRedirect(route('websites.index'));
    onboardingSubmit(OnboardingStep::Language)->assertRedirect(route('websites.index'));

    expect(onboardingProgressOf($this->workspace))->toBeNull();
});

it('keeps each workspace on its own wizard', function (): void {
    onboardingWalkTo(OnboardingStep::Publish);
    $mine = onboardingProgressOf($this->workspace);
    $other = Workspace::factory()->create(['default_locale' => 'en']);

    $this->actingAs($other->owner);
    $this->get(route('onboarding.index'))->assertRedirect(route('onboarding.show', 'language'));
    $this->get(route('onboarding.show', 'publish'))->assertRedirect(route('onboarding.show', 'language'));
    onboardingSubmit(OnboardingStep::Publish, ['slug' => 'taken-over'])->assertRedirect(route('onboarding.show', 'language'));
    $this->delete(route('onboarding.destroy'));

    $after = onboardingProgressOf($this->workspace);

    expect($after?->only(['step', 'website_id', 'skipped_at']))->toEqual($mine?->only(['step', 'website_id', 'skipped_at']))
        ->and($after?->website?->slug)->not->toBe('taken-over')
        ->and($after?->website?->isLive())->toBeFalse()
        ->and(onboardingProgressOf($other)?->step)->toBe(OnboardingStep::Language)
        ->and(onboardingProgressOf($other)?->skipped_at)->not->toBeNull();
});

it('is only for signed-in owners', function (string $method, string $uri): void {
    auth()->logout();

    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'the start' => ['GET', '/onboarding'],
    'a step' => ['GET', '/onboarding/language'],
    'a submit' => ['PUT', '/onboarding/language'],
    'skipping' => ['DELETE', '/onboarding'],
]);

it('answers 404 for a step that does not exist', function (): void {
    $this->get('/onboarding/payment')->assertNotFound();
});

it('shows the steps in Arabic, right to left', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'ar'])->save();
    onboardingWalkTo(OnboardingStep::Theme);

    $this->get(route('onboarding.show', 'theme'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSeeText(__('onboarding.steps.theme.title', [], 'ar'))
        ->assertSeeText(__('onboarding.progress', ['number' => 4, 'count' => 7], 'ar'));
});
