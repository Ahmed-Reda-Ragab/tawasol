<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormField;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\FormFieldType;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\ReadyForm;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Services\FormSchemas;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\ReadyForms;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/*
 * Ready-made questions (S28): a logo, a photo session or a video request, offered in the editor
 * and already in the request form of the creative presets.
 */

beforeEach(function (): void {
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inReadyWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

function allowFileQuestions(bool $allowed): void
{
    config(['plans.plans.free.features' => [...config('plans.plans.free.features'), 'forms.files' => $allowed]]);
}

function readyWebsite(string $preset): Website
{
    return inReadyWorkspace(fn (): Website => app(CreateWebsite::class)->handle('Studio', app(PresetRegistry::class)->find($preset), [Locale::Arabic, Locale::English]));
}

function readySchema(Website $website): FormSchema
{
    return inReadyWorkspace(fn (): FormSchema => app(FormSchemas::class)->forSection(
        PageSection::query()->where('website_id', $website->id)->where('type', 'service_request')->sole(),
        [Locale::Arabic, Locale::English],
    ));
}

it('writes every question in both languages, with matching options', function (ReadyForm $form): void {
    allowFileQuestions(true);

    [$arabic, $english] = inReadyWorkspace(fn (): array => [
        app(ReadyForms::class)->questions($form, Locale::Arabic),
        app(ReadyForms::class)->questions($form, Locale::English),
    ]);

    expect($arabic)->toHaveCount(count($form->questions()))->toHaveCount(count($english));

    foreach ($arabic as $position => $question) {
        $lines = array_filter(explode("\n", $question['options']));

        expect($question['label'])->not->toContain('ready_forms.')->not->toBe($english[$position]['label'])
            ->and($english[$position]['label'])->not->toContain('ready_forms.')
            ->and($lines)->toHaveCount(count(array_filter(explode("\n", $english[$position]['options']))))
            ->and(count($lines) >= 2)->toBe(FormFieldType::from($question['type'])->hasOwnOptions());
    }
})->with(ReadyForm::cases());

it('starts each creative preset with its questions and a header button to the form', function (string $preset, ReadyForm $form): void {
    allowFileQuestions(true);
    $website = readyWebsite($preset);
    $schema = readySchema($website);

    expect(array_map(fn (FormField $field): FormFieldType => $field->type, $schema->questions))->toBe(array_column($form->questions(), 0))
        ->and(HeaderAction::fromSettings($website->settings))->toBe(HeaderAction::ServiceRequest);
})->with([
    'designer' => ['designer', ReadyForm::Logo],
    'photographer' => ['photographer', ReadyForm::PhotoSession],
    'video editor' => ['video_editor', ReadyForm::Video],
]);

it('leaves the file question out on a plan without file questions', function (): void {
    allowFileQuestions(false);

    $types = array_map(fn (FormField $field): FormFieldType => $field->type, readySchema(readyWebsite('designer'))->questions);

    expect($types)->toHaveCount(5)->not->toContain(FormFieldType::File);
});

it('turns a logo request into a lead with its answers', function (): void {
    allowFileQuestions(false);
    $website = readyWebsite('designer');
    $schema = readySchema($website);
    inReadyWorkspace(function () use ($website): void {
        $website->update(['slug' => 'studio']);
        app(PublishWebsite::class)->handle($website, $this->workspace->owner);
    });

    $page = $this->get(route('sites.page', ['site' => 'studio', 'locale' => 'en']))->assertOk();
    $answers = ['name' => 'Sara', 'phone' => '01012345678', 'message' => 'A logo for my bakery'];

    foreach ($schema->questions as $question) {
        $page->assertSee($question->labels['en']);
        $answers[$question->key] = match ($question->type) {
            FormFieldType::MultiChoice => ['1', '3'],
            default => 'Bread House',
        };
    }

    $this->withHeader('Accept', 'application/json')->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => $schema->sectionId,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($website->id, $schema->sectionId, now()->getTimestamp() - 10),
        ...$answers,
    ])->assertSuccessful();

    [$lead, $submission] = inReadyWorkspace(fn (): array => [Lead::query()->sole(), FormSubmission::query()->sole()]);

    expect($submission->lead_id)->toBe($lead->id)
        ->and(json_encode($submission->answers, JSON_UNESCAPED_UNICODE))->toContain('Bread House', 'Simple and modern', 'Luxurious');
});

it('offers the ready-made questions in request forms, and never for appointments', function (string $type, bool $offered): void {
    $website = readyWebsite('freelancer');
    $sectionType = app(SectionRegistry::class)->find($type);
    $section = inReadyWorkspace(fn (): PageSection => app(AddSection::class)->handle($website, $sectionType, $sectionType->variants()[0]));

    $response = $this->actingAs($this->workspace->owner)->get(route('websites.sections.index', ['website' => $website, 'section' => $section->id]))->assertOk();

    $offered
        ? $response->assertSee('data-ready-form="logo"', false)->assertSeeText('Photo session request')
        : $response->assertDontSee('data-ready-form=', false);
})->with([
    'service request' => ['service_request', true],
    'call-back' => ['callback', false],
    'appointment' => [AppointmentSection::KEY, false],
]);
