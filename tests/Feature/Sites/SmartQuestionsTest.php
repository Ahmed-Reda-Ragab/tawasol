<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Testing\TestResponse;

/*
 * Number and several-choice questions, and questions asked only after a certain answer (S26):
 * in the editor, on the published form and at its endpoint.
 */

beforeEach(function (): void {
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
    $this->workspace = Workspace::factory()->create(['default_locale' => 'en']);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();

    inSmartWorkspace(function (): void {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        $this->website = app(CreateWebsite::class)->handle('Studio', app(PresetRegistry::class)->find('freelancer'), [Locale::English]);
        $this->website->update(['slug' => 'studio']);
        $this->section = app(AddSection::class)->handle($this->website, app(SectionRegistry::class)->find('callback'), 'card');
    });
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inSmartWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * Whether the plan every test workspace is on includes conditions.
 */
function allowConditions(bool $allowed): void
{
    config(['plans.plans.free.features' => [...config('plans.plans.free.features'), 'forms.conditions' => $allowed]]);
}

/**
 * Has a site? yes → which pages (several) → "Shop" → how many products (a number).
 *
 * @return list<array<string, string>>
 */
function smartQuestions(): array
{
    return [
        ['id' => 'site', 'label' => 'Do you have a site?', 'type' => 'yes_no', 'options' => '', 'required' => '1', 'show_when' => ''],
        ['id' => 'pages', 'label' => 'Which pages?', 'type' => 'multi_choice', 'options' => "Home\nShop\nBlog", 'required' => '1', 'show_when' => 'site:yes'],
        ['id' => 'items', 'label' => 'How many products?', 'type' => 'number', 'options' => '', 'required' => '1', 'show_when' => 'pages:2'],
    ];
}

/**
 * @param  list<array<string, string>>  $questions
 */
function saveSmartQuestions(array $questions): TestResponse
{
    $content = inSmartWorkspace(fn (): array => PageSection::query()->findOrFail(test()->section->id)->contentFor('en'));

    return test()->actingAs(test()->workspace->owner)->putJson(route('websites.sections.update', [test()->website, test()->section]), [
        'content' => ['en' => [...$content, 'questions' => $questions]],
    ]);
}

function publishSmartSite(): void
{
    inSmartWorkspace(fn () => app(PublishWebsite::class)->handle(Website::query()->findOrFail(test()->website->id), test()->workspace->owner));
}

/**
 * @param  array<string, mixed>  $answers
 */
function sendSmartForm(array $answers): TestResponse
{
    return test()->withHeader('Accept', 'application/json')->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => test()->section->id,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue(test()->website->id, test()->section->id, now()->getTimestamp() - 10),
        FormSchema::HONEYPOT_INPUT => '',
        'name' => 'Sara',
        'phone' => '01012345678',
        ...$answers,
    ]);
}

/**
 * The answers to the custom questions of the only submission, by key.
 *
 * @return array<string, string>
 */
function smartAnswers(): array
{
    return collect(FormSubmission::withoutWorkspaceScope()->sole()->answers)
        ->filter(fn (array $answer): bool => str_starts_with($answer['key'], 'q_'))
        ->pluck('value', 'key')
        ->all();
}

it('asks a question only after its answer, and keeps what was asked', function (array $input, array $kept): void {
    allowConditions(true);
    saveSmartQuestions(smartQuestions())->assertOk();
    publishSmartSite();

    sendSmartForm($input)->assertOk();

    expect(smartAnswers())->toBe($kept);
})->with([
    'the condition is not met: not required' => [['q_site' => 'no'], ['q_site' => 'No']],
    'a forged answer to a question that was not asked is dropped' => [['q_site' => 'no', 'q_pages' => ['2'], 'q_items' => '7'], ['q_site' => 'No']],
    'several answers' => [['q_site' => 'yes', 'q_pages' => ['1', '3']], ['q_site' => 'Yes', 'q_pages' => 'Home, Blog']],
    'a chain' => [['q_site' => 'yes', 'q_pages' => ['2'], 'q_items' => '40'], ['q_site' => 'Yes', 'q_pages' => 'Shop', 'q_items' => '40']],
    'Arabic digits and separators' => [['q_site' => 'yes', 'q_pages' => ['2'], 'q_items' => '١٬٥٠٠'], ['q_site' => 'Yes', 'q_pages' => 'Shop', 'q_items' => '1500']],
]);

it('requires and checks a question that was asked', function (array $input, string $failing): void {
    allowConditions(true);
    saveSmartQuestions(smartQuestions())->assertOk();
    publishSmartSite();

    sendSmartForm($input)->assertUnprocessable()->assertJsonValidationErrors([$failing]);

    expect(Lead::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'nothing chosen' => [['q_site' => 'yes'], 'q_pages'],
    'an empty list' => [['q_site' => 'yes', 'q_pages' => []], 'q_pages'],
    'not a list' => [['q_site' => 'yes', 'q_pages' => '2'], 'q_pages'],
    'an option that is not there' => [['q_site' => 'yes', 'q_pages' => ['9']], 'q_pages.0'],
    'a number left out' => [['q_site' => 'yes', 'q_pages' => ['2']], 'q_items'],
    'words for a number' => [['q_site' => 'yes', 'q_pages' => ['2'], 'q_items' => 'many'], 'q_items'],
]);

it('draws conditional questions for the script, required only once they show', function (): void {
    allowConditions(true);
    saveSmartQuestions(smartQuestions())->assertOk();
    publishSmartSite();

    $html = (string) $this->get(route('sites.page', ['site' => 'studio']))->assertOk()->getContent();

    expect($html)->toMatch('/data-form-input="q_pages"\s+data-depends-on="q_site" data-depends-value="yes"/')
        ->toContain('name="q_pages[]"')
        ->toMatch('/data-form-input="q_items"\s+data-depends-on="q_pages" data-depends-value="2"/')
        ->and(preg_match('/<input[^>]*name="q_items"[^>]*>/s', $html, $input))->toBe(1)
        ->and($input[0])->not->toContain('required')
        ->toContain('inputmode="decimal"');
});

it('fills the chosen answers in again for a visitor without JavaScript', function (): void {
    allowConditions(true);
    saveSmartQuestions(smartQuestions())->assertOk();
    publishSmartSite();
    $this->withHeader('Accept', 'text/html');

    $response = $this->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => $this->section->id,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($this->website->id, $this->section->id, now()->getTimestamp() - 10),
        'name' => 'Sara',
        'phone' => '01012345678',
        'q_site' => 'yes',
        'q_pages' => ['2', '3'],
    ])->assertStatus(303);

    $html = (string) $this->get((string) $response->headers->get('Location'))->assertOk()->getContent();

    expect(preg_match_all('/name="q_pages\[\]"\s+value="[23]"\s+checked/', $html))->toBe(2);
});

it('refuses a condition that cannot be met', function (string $condition): void {
    allowConditions(true);
    $questions = smartQuestions();
    $questions[1]['show_when'] = $condition;

    saveSmartQuestions($questions)->assertUnprocessable();
})->with([
    'a question that is not there' => 'gone:1',
    'a later question' => 'items:1',
    'itself' => 'pages:1',
    'an answer that is not there' => 'site:3',
    'malformed' => 'site',
]);

it('always asks a question whose condition no longer resolves', function (): void {
    $type = app(SectionRegistry::class)->find('callback');
    $questions = array_slice(smartQuestions(), 1, 1);
    $schema = $type->schema(['en' => ['questions' => $questions]], [], [Locale::English]);

    expect($schema->questions[0]->showWhen)->toBeNull();
});

it('refuses new conditions without the plan feature, but not other question changes', function (): void {
    allowConditions(false);

    saveSmartQuestions(smartQuestions())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.en.questions' => __('editor.questions.conditions_locked', [], 'en')]);

    saveSmartQuestions(array_map(fn (array $question): array => [...$question, 'show_when' => ''], smartQuestions()))->assertOk();
});

it('keeps conditions working after a downgrade, and lets the owner edit around or remove them', function (): void {
    allowConditions(true);
    saveSmartQuestions(smartQuestions())->assertOk();
    allowConditions(false);

    $questions = smartQuestions();
    $questions[1]['label'] = 'Pages you need';
    saveSmartQuestions($questions)->assertOk();
    publishSmartSite();
    sendSmartForm(['q_site' => 'no'])->assertOk();

    $questions[1]['show_when'] = 'site:no';
    saveSmartQuestions($questions)->assertUnprocessable();

    $questions[1]['show_when'] = '';
    saveSmartQuestions($questions)->assertOk();
});

it('gives conditions to the paid plans only', function (): void {
    expect(array_map(fn (array $plan): bool => $plan['features']['forms.conditions'], config('plans.plans')))
        ->toBe(['free' => false, 'pro' => true, 'business' => true]);
});

it('still accepts a form published before these questions existed', function (): void {
    allowConditions(true);
    saveSmartQuestions([['id' => 'old', 'label' => 'Your city?', 'type' => 'short_text', 'options' => '', 'required' => '1']])->assertOk();
    publishSmartSite();

    // The snapshot as it was stored before S26: no show_when anywhere.
    $version = WebsiteVersion::withoutWorkspaceScope()->sole();
    $snapshot = $version->snapshot;

    foreach (['fields', 'questions'] as $list) {
        foreach (array_keys($snapshot['form_schemas'][$this->section->id][$list]) as $index) {
            unset($snapshot['form_schemas'][$this->section->id][$list][$index]['show_when']);
        }
    }

    WebsiteVersion::withoutWorkspaceScope()->whereKey($version->id)->toBase()->update(['snapshot' => json_encode($snapshot)]);

    $this->get(route('sites.page', ['site' => 'studio']))->assertOk()->assertSee('name="q_old"', false);
    sendSmartForm([])->assertUnprocessable()->assertJsonValidationErrors(['q_old']);
    sendSmartForm(['q_old' => 'Giza'])->assertOk();

    expect(smartAnswers())->toBe(['q_old' => 'Giza']);
});
