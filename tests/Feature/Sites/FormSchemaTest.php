<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\AfterSubmit;
use App\Modules\Sites\Sections\FormSectionType;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;

/*
 * The form schema (P1-39, P1-43): what a form section accepts, as the public endpoint
 * (P1-11) will use it. rules() validates a submit; answers() turns the validated input
 * into the CRM's {key, label, value, type} list; toArray()/fromArray() store it in the
 * published snapshot.
 */

beforeEach(function (): void {
    enterWorkspace();
});

const FORM_SCHEMA_SECTION = '01jformschema00000000000000';

/**
 * The schema of a form type from its starting content in Arabic and English. $shared is
 * merged into both languages (field flags, question types); $arabic and $english into one each.
 *
 * @param  array<string, mixed>  $shared
 * @param  array<string, mixed>  $arabic
 * @param  array<string, mixed>  $english
 */
function formSchemaFor(string $type, array $shared = [], array $arabic = [], array $english = []): FormSchema
{
    $sectionType = app(SectionRegistry::class)->find($type);
    assert($sectionType instanceof FormSectionType);

    return $sectionType->schema([
        'ar' => [...$sectionType->defaults(Locale::Arabic, 'freelancer'), ...$shared, ...$arabic],
        'en' => [...$sectionType->defaults(Locale::English, 'freelancer'), ...$shared, ...$english],
    ], [], [Locale::Arabic, Locale::English], FORM_SCHEMA_SECTION);
}

/**
 * Field flags for a form, from its defaults with some fields changed.
 *
 * @param  array<string, array{shown?: bool, required?: bool}>  $changes
 * @return array{fields: array<string, array{shown: bool, required: bool}>}
 */
function formSchemaFields(string $type, array $changes): array
{
    $sectionType = app(SectionRegistry::class)->find($type);
    assert($sectionType instanceof FormSectionType);

    $fields = $sectionType->fieldSettings()->defaults();

    foreach ($changes as $key => $flags) {
        $fields[$key] = [...$fields[$key], ...$flags];
    }

    return ['fields' => $fields];
}

/**
 * Two custom questions of each kind, as the editor stores them (ids from the list items).
 *
 * @return array{ar: array{questions: list<array<string, mixed>>}, en: array{questions: list<array<string, mixed>>}}
 */
function formSchemaQuestions(): array
{
    $shared = [
        ['id' => 'qtext', 'type' => 'short_text', 'required' => true],
        ['id' => 'qlong', 'type' => 'long_text', 'required' => false],
        ['id' => 'qpick', 'type' => 'choice', 'required' => true],
        ['id' => 'qdate', 'type' => 'date', 'required' => false],
        ['id' => 'qyes', 'type' => 'yes_no', 'required' => false],
    ];
    $arabic = [['اسم المشروع', ''], ['وصف إضافي', ''], ['نوع العمل', "شعار\nهوية كاملة\nموقع"], ['تاريخ البدء', ''], ['هل لديك موقع؟', '']];
    $english = [['Project name', ''], ['More details', ''], ['Kind of work', "Logo\nFull identity\nWebsite"], ['Start date', ''], ['Do you have a website?', '']];

    $build = static fn (array $texts): array => array_map(
        static fn (array $question, array $text): array => [...$question, 'label' => $text[0], 'options' => $text[1]],
        $shared,
        $texts,
    );

    return ['ar' => ['questions' => $build($arabic)], 'en' => ['questions' => $build($english)]];
}

it('validates the visible standard fields of each form type, with the required ones required', function (string $type, array $rules, array $required): void {
    $schema = formSchemaFor($type);
    $requiredKeys = array_keys(array_filter($schema->rules(), static fn (array $rules): bool => $rules[0] === 'required'));

    expect(array_keys($schema->rules()))->toEqualCanonicalizing($rules)
        ->and($requiredKeys)->toEqualCanonicalizing($required)
        ->and($schema->formType)->toBe($type)
        ->and($schema->sectionId)->toBe(FORM_SCHEMA_SECTION);
})->with([
    'contact' => ['contact', ['name', 'email', 'phone', 'message'], ['name', 'email', 'message']],
    'call-back' => ['callback', ['name', 'phone', 'time_window'], ['name', 'phone']],
    'service request without services' => ['service_request', ['message', 'budget', 'timeline', 'name', 'phone', 'email'], ['message', 'name', 'phone']],
    'consultation without services' => ['consultation', ['preferred_contact', 'preferred_day', 'time_window', 'message', 'name', 'phone'], ['name', 'phone']],
]);

it('ignores a field the schema does not list, and a hidden field, when validating and in the answers', function (): void {
    $schema = formSchemaFor('contact');
    $input = ['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hello', 'company' => 'Hidden Co', 'is_admin' => '1', 'section_id' => 'x'];

    $validated = Validator::make($input, $schema->rules())->validate();

    expect($validated)->toEqual(['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hello'])
        ->and(array_column($schema->answers($input, Locale::English), 'key'))->toBe(['name', 'email', 'message']);
});

it('requires a required field, but neither an optional nor a hidden one', function (): void {
    $schema = formSchemaFor('contact');

    $missingName = Validator::make(['email' => 'sara@example.com', 'message' => 'Hello'], $schema->rules());
    $minimal = Validator::make(['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hello'], $schema->rules());

    expect($missingName->errors()->keys())->toBe(['name'])
        ->and($minimal->passes())->toBeTrue()
        ->and($schema->input('company'))->toBeNull();

    $withCompany = formSchemaFor('contact', formSchemaFields('contact', ['company' => ['shown' => true, 'required' => true]]));

    expect(Validator::make(['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hello'], $withCompany->rules())->errors()->keys())
        ->toBe(['company']);
});

it('never requires a field the owner hides, even when its stored flags say required', function (): void {
    $schema = formSchemaFor('contact', formSchemaFields('contact', ['message' => ['shown' => false, 'required' => true]]));

    expect($schema->input('message'))->toBeNull()
        ->and(Validator::make(['name' => 'Sara', 'email' => 'sara@example.com'], $schema->rules())->passes())->toBeTrue();
});

it('always asks the name, whatever the stored flags say', function (): void {
    $schema = formSchemaFor('contact', formSchemaFields('contact', ['name' => ['shown' => false, 'required' => false]]));

    expect($schema->input('name')?->required)->toBeTrue();
});

it('checks phone numbers loosely: digits in any script, spaces, +, -, ( and ), 6 to 20 characters', function (string $phone, bool $passes): void {
    $schema = formSchemaFor('callback');

    expect(Validator::make(['name' => 'Sara', 'phone' => $phone], $schema->rules())->passes())->toBe($passes);
})->with([
    'international' => ['+20 100 123 4567', true],
    'with brackets and dashes' => ['(02) 2345-6789', true],
    'Arabic-Indic digits' => ['٠١٠٠١٢٣٤٥٦٧', true],
    'Persian digits' => ['۰۹۱۲۳۴۵۶۷۸۹', true],
    'letters' => ['call me later', false],
    'too short' => ['12345', false],
    'too long' => ['+20 100 123 4567 8901', false],
    'symbols only' => ['+++---((', false],
]);

it('accepts only the listed options of a choice', function (): void {
    $logo = Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $paused = Service::factory()->inactive()->create();
    $schema = formSchemaFor('service_request');
    $valid = ['message' => 'A logo', 'name' => 'Sara', 'phone' => '+20 100 123 4567'];

    expect(Validator::make([...$valid, 'service' => $logo->id, 'timeline' => 'asap'], $schema->rules())->passes())->toBeTrue()
        ->and(Validator::make([...$valid, 'service' => $paused->id], $schema->rules())->errors()->keys())->toBe(['service'])
        ->and(Validator::make([...$valid, 'timeline' => 'tomorrow'], $schema->rules())->errors()->keys())->toBe(['timeline'])
        ->and(Validator::make([...$valid, 'budget' => 'a-million'], $schema->rules())->errors()->keys())->toBe(['budget'])
        ->and($schema->input('service')?->options[0]->labels)->toEqual(['ar' => 'تصميم شعار', 'en' => 'Logo design']);
});

it('offers the owner\'s budget ranges by their ids, labelled in each language', function (): void {
    $schema = formSchemaFor('service_request', arabic: ['budgets' => [['id' => 'small', 'label' => 'صغيرة'], ['id' => 'large', 'label' => 'كبيرة']]], english: ['budgets' => [['id' => 'small', 'label' => 'Small'], ['id' => 'large', 'label' => 'Large']]]);

    expect(array_map(static fn ($option): array => $option->toArray(), $schema->input('budget')?->options ?? []))->toEqual([
        ['value' => 'small', 'label' => ['ar' => 'صغيرة', 'en' => 'Small']],
        ['value' => 'large', 'label' => ['ar' => 'كبيرة', 'en' => 'Large']],
    ]);
});

it('leaves out a choice that has no options', function (): void {
    $schema = formSchemaFor('service_request', ['budgets' => []]);

    expect($schema->input('service'))->toBeNull()
        ->and($schema->input('budget'))->toBeNull()
        ->and($schema->input('timeline'))->not->toBeNull();
});

it('checks dates as year-month-day, and a preferred day from today on', function (string $key, string $date, bool $passes): void {
    $schema = formSchemaFor('consultation', [], formSchemaQuestions()['ar'], formSchemaQuestions()['en']);
    $input = ['name' => 'Sara', 'phone' => '+20 100 123 4567', 'q_qtext' => 'Rebrand', 'q_qpick' => '1', $key => $date];

    expect(Validator::make($input, $schema->rules())->passes())->toBe($passes);
})->with([
    'preferred day today' => ['preferred_day', now()->toDateString(), true],
    'preferred day next month' => ['preferred_day', now()->addMonth()->toDateString(), true],
    'preferred day in the past' => ['preferred_day', '2020-01-01', false],
    'preferred day in another format' => ['preferred_day', now()->addDay()->format('d/m/Y'), false],
    'a custom date in the past' => ['q_qdate', '2020-01-01', true],
    'a custom date in another format' => ['q_qdate', '01-01-2030', false],
    'a custom date that does not exist' => ['q_qdate', '2030-02-30', false],
]);

it('adds the custom questions after the standard fields, keyed by their stable ids', function (): void {
    $questions = formSchemaQuestions();
    $schema = formSchemaFor('contact', [], $questions['ar'], $questions['en']);

    expect(array_keys($schema->rules()))->toBe(['name', 'email', 'phone', 'message', 'q_qtext', 'q_qlong', 'q_qpick', 'q_qdate', 'q_qyes'])
        ->and($schema->rules()['q_qtext'])->toBe(['required', 'string', 'max:200'])
        ->and($schema->rules()['q_qpick'])->toBe(['required', 'string', 'in:1,2,3'])
        ->and($schema->rules()['q_qyes'])->toBe(['nullable', 'string', 'in:yes,no'])
        ->and($schema->input('q_qpick')?->labels)->toEqual(['ar' => 'نوع العمل', 'en' => 'Kind of work']);
});

it('validates a custom choice against its own options', function (string $answer, bool $passes): void {
    $questions = formSchemaQuestions();
    $schema = formSchemaFor('contact', [], $questions['ar'], $questions['en']);
    $input = ['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hi', 'q_qtext' => 'Rebrand', 'q_qpick' => $answer];

    expect(Validator::make($input, $schema->rules())->passes())->toBe($passes);
})->with([
    'the first option' => ['1', true],
    'the last option' => ['3', true],
    'past the last option' => ['4', false],
    'an option label instead of its value' => ['Logo', false],
]);

it('leaves out a custom choice with fewer than two options, and a question with no label', function (): void {
    $schema = formSchemaFor('contact', [], ['questions' => [
        ['id' => 'one', 'type' => 'choice', 'label' => 'اختر', 'options' => 'واحد', 'required' => true],
        ['id' => 'blank', 'type' => 'short_text', 'label' => '', 'options' => '', 'required' => true],
    ]], ['questions' => [
        ['id' => 'one', 'type' => 'choice', 'label' => 'Pick', 'options' => 'One', 'required' => true],
        ['id' => 'blank', 'type' => 'short_text', 'label' => '', 'options' => '', 'required' => true],
    ]]);

    expect($schema->questions)->toBe([]);
});

it('gives the answers with each label in the visitor\'s language, as the form reads at submit time', function (Locale $locale, array $expected): void {
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $questions = formSchemaQuestions();
    $schema = formSchemaFor('service_request', formSchemaFields('service_request', ['consent' => ['shown' => true, 'required' => true]]), $questions['ar'], $questions['en']);
    $service = $schema->input('service')?->options[0]->value;

    $answers = $schema->answers([
        'service' => $service,
        'message' => 'A new logo',
        'timeline' => 'month',
        'name' => 'Sara',
        'phone' => '+20 100 123 4567',
        'email' => '',
        'q_qtext' => 'Bloom',
        'q_qpick' => '2',
        'q_qyes' => 'no',
        'consent' => '1',
        'forged' => 'ignored',
    ], $locale);

    expect($answers)->toEqual($expected);
})->with([
    'Arabic' => [Locale::Arabic, [
        ['key' => 'service', 'label' => 'الخدمة', 'value' => 'تصميم شعار', 'type' => 'choice'],
        ['key' => 'message', 'label' => 'تفاصيل طلبك', 'value' => 'A new logo', 'type' => 'long_text'],
        ['key' => 'timeline', 'label' => 'متى تحتاج إليها؟', 'value' => 'خلال شهر', 'type' => 'choice'],
        ['key' => 'name', 'label' => 'الاسم', 'value' => 'Sara', 'type' => 'short_text'],
        ['key' => 'phone', 'label' => 'رقم الهاتف', 'value' => '+20 100 123 4567', 'type' => 'phone'],
        ['key' => 'consent', 'label' => 'أوافق على التواصل معي بشأن طلبي.', 'value' => 'نعم', 'type' => 'consent'],
        ['key' => 'q_qtext', 'label' => 'اسم المشروع', 'value' => 'Bloom', 'type' => 'short_text'],
        ['key' => 'q_qpick', 'label' => 'نوع العمل', 'value' => 'هوية كاملة', 'type' => 'choice'],
        ['key' => 'q_qyes', 'label' => 'هل لديك موقع؟', 'value' => 'لا', 'type' => 'yes_no'],
    ]],
    'English' => [Locale::English, [
        ['key' => 'service', 'label' => 'Service', 'value' => 'Logo design', 'type' => 'choice'],
        ['key' => 'message', 'label' => 'Details of your request', 'value' => 'A new logo', 'type' => 'long_text'],
        ['key' => 'timeline', 'label' => 'When do you need it?', 'value' => 'Within a month', 'type' => 'choice'],
        ['key' => 'name', 'label' => 'Name', 'value' => 'Sara', 'type' => 'short_text'],
        ['key' => 'phone', 'label' => 'Phone', 'value' => '+20 100 123 4567', 'type' => 'phone'],
        ['key' => 'consent', 'label' => 'I agree to be contacted about my request.', 'value' => 'Yes', 'type' => 'consent'],
        ['key' => 'q_qtext', 'label' => 'Project name', 'value' => 'Bloom', 'type' => 'short_text'],
        ['key' => 'q_qpick', 'label' => 'Kind of work', 'value' => 'Full identity', 'type' => 'choice'],
        ['key' => 'q_qyes', 'label' => 'Do you have a website?', 'value' => 'No', 'type' => 'yes_no'],
    ]],
]);

it('labels a custom question with its label at the time of the submit, not later', function (): void {
    $questions = formSchemaQuestions();
    $before = formSchemaFor('contact', [], $questions['ar'], $questions['en']);
    $answersBefore = $before->answers(['name' => 'Sara', 'q_qtext' => 'Bloom'], Locale::English);

    $questions['en']['questions'][0]['label'] = 'Renamed question';
    $after = formSchemaFor('contact', [], $questions['ar'], $questions['en']);

    expect($answersBefore[1])->toEqual(['key' => 'q_qtext', 'label' => 'Project name', 'value' => 'Bloom', 'type' => 'short_text'])
        ->and($after->answers(['q_qtext' => 'Bloom'], Locale::English)[0]['label'])->toBe('Renamed question')
        ->and($after->input('q_qtext')?->key)->toBe($before->input('q_qtext')?->key);
});

it('requires the consent box to be ticked when the owner requires it', function (): void {
    $schema = formSchemaFor('contact', formSchemaFields('contact', ['consent' => ['shown' => true, 'required' => true]]));
    $input = ['name' => 'Sara', 'email' => 'sara@example.com', 'message' => 'Hi'];

    expect(Validator::make($input, $schema->rules())->errors()->keys())->toBe(['consent'])
        ->and(Validator::make([...$input, 'consent' => '1'], $schema->rules())->passes())->toBeTrue()
        ->and($schema->input('consent')?->label(Locale::Arabic))->toBe('أوافق على التواصل معي بشأن طلبي.');
});

it('labels every input, the button and the thank-you message in both languages', function (): void {
    $schema = formSchemaFor('callback', arabic: ['success_message' => 'شكرًا'], english: ['success_message' => 'Thanks']);

    foreach ($schema->inputs() as $input) {
        expect($input->labels)->toHaveKeys(['ar', 'en']);
    }

    expect($schema->locales)->toBe(['ar', 'en'])
        ->and($schema->submitLabel(Locale::Arabic))->toBe('اتصل بي')
        ->and($schema->submitLabel(Locale::English))->toBe('Call me back')
        ->and($schema->successMessage(Locale::Arabic))->toBe('شكرًا')
        ->and($schema->successMessage(Locale::English))->toBe('Thanks')
        ->and($schema->attributes(Locale::English))->toEqual(['name' => 'Name', 'phone' => 'Phone', 'time_window' => 'Best time to call']);
});

it('falls back to the default copy when the owner clears the button label and the thank-you message', function (): void {
    $schema = formSchemaFor('contact', ['button_label' => '', 'success_message' => '  ']);

    expect($schema->submitLabel(Locale::English))->toBe('Send')
        ->and($schema->successMessage(Locale::Arabic))->toBe('شكرًا لك، وصل طلبك وسأرد عليك قريبًا.');
});

it('survives a trip through the snapshot unchanged', function (): void {
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $questions = formSchemaQuestions();
    $schema = formSchemaFor('service_request', ['after_submit' => 'whatsapp'], $questions['ar'], $questions['en']);

    $stored = json_decode((string) json_encode($schema->toArray()), true);
    $restored = FormSchema::fromArray($stored);

    expect($restored->toArray())->toEqual($schema->toArray())
        ->and($restored->rules())->toEqual($schema->rules())
        ->and($restored->afterSubmit)->toBe(AfterSubmit::WhatsApp)
        ->and($stored)->toHaveKeys(['version', 'form_type', 'section_id', 'locales', 'fields', 'questions', 'submit_label', 'success_message', 'after_submit'])
        ->and($stored['fields'][0])->toHaveKeys(['key', 'type', 'required', 'label', 'rules', 'options', 'autocomplete', 'inputmode']);
});

it('refuses a stored schema without a form type or with an unknown field type', function (array $data): void {
    expect(fn () => FormSchema::fromArray($data))->toThrow(InvalidArgumentException::class);
})->with([
    'no form type' => [['fields' => []]],
    'an unknown field type' => [['form_type' => 'contact', 'fields' => [['key' => 'name', 'type' => 'signature']]]],
]);
