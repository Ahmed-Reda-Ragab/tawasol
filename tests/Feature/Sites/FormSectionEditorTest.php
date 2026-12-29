<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\FormSchemas;
use App\Modules\Sites\Services\SectionRegistry;

/*
 * Form sections in the editor (P1-39, P1-43): the table of standard fields entered once for
 * every language, the custom questions repeater, and the server's refusals.
 */

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);

    $this->website = Website::factory()->create(['locales' => ['ar', 'en']]);
    $this->page = WebsitePage::factory()->create(['website_id' => $this->website->id]);
});

/**
 * A form section of the given type on the test page, with its starting content in both languages.
 */
function formEditorSection(string $type, string $variant): PageSection
{
    $sectionType = app(SectionRegistry::class)->find($type);

    return PageSection::factory()->create([
        'page_id' => test()->page->id,
        'type' => $type,
        'variant' => $variant,
        'settings' => [],
        'content' => [
            'ar' => (array) $sectionType?->defaults(Locale::Arabic, 'freelancer'),
            'en' => (array) $sectionType?->defaults(Locale::English, 'freelancer'),
        ],
    ]);
}

/**
 * What the editor posts for a contact form: the field flags and the shared parts of the
 * questions in the first language only, the question labels and options in each.
 *
 * @param  array<string, array{shown: string, required: string}>  $fields
 * @param  list<array<string, string>>  $arabicQuestions
 * @param  list<array<string, string>>  $englishQuestions
 * @return array<string, array<string, mixed>>
 */
function formEditorPost(array $fields, array $arabicQuestions = [], array $englishQuestions = []): array
{
    return [
        'ar' => [
            'title' => 'تواصل معي',
            'button_label' => 'إرسال',
            'fields' => $fields,
            'questions' => $arabicQuestions,
            'after_submit' => 'whatsapp',
        ],
        'en' => [
            'title' => 'Contact me',
            'button_label' => 'Send',
            'questions' => $englishQuestions,
        ],
    ];
}

it('draws the field table once for every language, with the name locked, and the custom questions', function (string $type, string $variant, array $keys): void {
    $section = formEditorSection($type, $variant);

    $response = $this->get(route('websites.sections.index', ['website' => $this->website, 'section' => $section->id]))
        ->assertOk()
        ->assertSee('x-data="formFields"', false)
        ->assertSee(__('editor.form_fields.why', [], 'en'))
        ->assertSee(__('sections.fields.custom_questions', [], 'en'))
        ->assertSee(__('forms.question_types.choice', [], 'en'))
        ->assertDontSee('name="content[en][fields]', false)
        ->assertDontSee('name="content[ar][fields][name][shown]"', false);

    foreach ($keys as $key) {
        $response->assertSee('name="content[ar][fields]['.$key.'][shown]"', false);
    }

    expect($response->getContent())->toMatch('/data-form-field="name"\s+data-locked="true"/');
})->with([
    'contact' => ['contact', 'form', ['email', 'phone', 'company', 'message']],
    'call-back' => ['callback', 'band', ['time_window', 'email']],
    'service request' => ['service_request', 'steps', ['service', 'budget', 'timeline', 'phone']],
    'consultation' => ['consultation', 'card', ['preferred_contact', 'preferred_day', 'time_window', 'phone']],
]);

it('saves the field flags and the custom questions in every language, keeping the question ids', function (): void {
    $section = formEditorSection('contact', 'form');
    $content = formEditorPost(
        ['email' => ['shown' => '1', 'required' => '0'], 'phone' => ['shown' => '1', 'required' => '1'], 'company' => ['shown' => '1', 'required' => '0']],
        [
            ['id' => '01jquestionbudget000000000', 'type' => 'choice', 'label' => 'ما الميزانية؟', 'options' => "صغيرة\nكبيرة", 'required' => '1'],
            ['id' => '01jquestionstart0000000000', 'type' => 'date', 'label' => 'متى نبدأ؟', 'options' => '', 'required' => '0'],
        ],
        [
            ['id' => '01jquestionstart0000000000', 'label' => 'When do we start?', 'options' => ''],
            ['id' => '01jquestionbudget000000000', 'label' => 'What is the budget?', 'options' => "Small\nLarge"],
        ],
    );

    $this->putJson(route('websites.sections.update', [$this->website, $section]), ['content' => $content])->assertOk();

    $stored = $section->fresh()->content;
    $schema = app(FormSchemas::class)->forSection($section->fresh(), [Locale::Arabic, Locale::English]);

    expect($stored['en']['fields'])->toEqual($stored['ar']['fields'])
        ->and($stored['en']['fields']['phone'])->toEqual(['shown' => true, 'required' => true])
        ->and($stored['en']['fields']['company'])->toEqual(['shown' => true, 'required' => false])
        ->and($stored['en']['after_submit'])->toBe('whatsapp')
        ->and(array_column($stored['en']['questions'], 'id'))->toBe(['01jquestionbudget000000000', '01jquestionstart0000000000'])
        ->and($stored['en']['questions'][0])->toMatchArray(['label' => 'What is the budget?', 'type' => 'choice', 'options' => "Small\nLarge"])
        ->and($schema?->input('q_01jquestionbudget000000000')?->required)->toBeTrue()
        ->and($schema?->input('q_01jquestionbudget000000000')?->option('2')?->label(Locale::English))->toBe('Large')
        ->and($schema?->input('q_01jquestionstart0000000000')?->label(Locale::Arabic))->toBe('متى نبدأ؟')
        ->and($schema?->input('company'))->not->toBeNull();
});

it('refuses field settings that leave the owner no way to reply, and keeps the saved ones', function (): void {
    $section = formEditorSection('contact', 'form');

    $this->putJson(route('websites.sections.update', [$this->website, $section]), ['content' => formEditorPost([
        'email' => ['shown' => '0', 'required' => '0'],
        'phone' => ['shown' => '1', 'required' => '0'],
    ])])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.ar.fields' => __('editor.form_fields.reply_channel', [], 'en')]);

    expect($section->fresh()->content['en']['fields']['email'])->toEqual(['shown' => true, 'required' => true]);
});

it('refuses a choice question with fewer than two options', function (): void {
    $section = formEditorSection('contact', 'form');

    $this->putJson(route('websites.sections.update', [$this->website, $section]), ['content' => formEditorPost(
        ['email' => ['shown' => '1', 'required' => '1']],
        [['id' => '01jquestiononly00000000000', 'type' => 'choice', 'label' => 'اختر', 'options' => 'واحد', 'required' => '0']],
        [['id' => '01jquestiononly00000000000', 'label' => 'Pick', 'options' => 'One']],
    )])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.ar.questions']);

    expect($section->fresh()->content['en']['questions'])->toBe([]);
});
