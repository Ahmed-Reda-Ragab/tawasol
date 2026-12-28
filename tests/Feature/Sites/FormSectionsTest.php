<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Sections\FormSectionType;
use App\Modules\Sites\Services\FormSchemas;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\WhatsAppSummary;
use App\Modules\Sites\Themes\Themes;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

/*
 * The form sections on a page (P1-39 … P1-43): contact, call-back, service request and
 * consultation, drawn by <x-sites.form> in every theme and in the shared views.
 */

beforeEach(function (): void {
    enterWorkspace();
});

const FORM_SECTIONS_ID = '01jformsections000000000000';

/**
 * A form section with its starting content in Arabic and English. $shared is merged into
 * both languages, $arabic and $english into one each.
 *
 * @param  array<string, mixed>  $shared
 * @param  array<string, mixed>  $arabic
 * @param  array<string, mixed>  $english
 */
function formSectionModel(string $type, string $variant, array $shared = [], array $arabic = [], array $english = [], string $id = FORM_SECTIONS_ID): PageSection
{
    $sectionType = app(SectionRegistry::class)->find($type);

    return (new PageSection)->forceFill([
        'id' => $id,
        'type' => $type,
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [
            'ar' => [...(array) $sectionType?->defaults(Locale::Arabic, 'freelancer'), ...$shared, ...$arabic],
            'en' => [...(array) $sectionType?->defaults(Locale::English, 'freelancer'), ...$shared, ...$english],
        ],
        'binding' => null,
        'settings' => [],
        'is_visible' => true,
    ]);
}

/**
 * Renders a form section in one page language while the dashboard is in the other, so a
 * word in the wrong language shows up.
 *
 * @param  array<string, mixed>  $shared
 */
function formSectionHtml(string $theme, string $type, string $variant, Locale $locale, array $shared = [], bool $preview = false, ?PageSection $section = null): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $site = new SiteContext($locale, app(ProfileReader::class)->current($locale), $preview);

    return (string) app(SectionRenderer::class)->render($theme, $section ?? formSectionModel($type, $variant, $shared), $site)?->toHtml();
}

/**
 * Renders a form section during a real web request, so the session (errors, old input,
 * the flash after a submit) reaches the form the way it does after a redirect.
 *
 * @param  array<string, mixed>  $session
 */
function formSectionAfterSubmit(string $type, string $variant, array $session): string
{
    Route::middleware('web')->get('/_test/form-section', fn (): string => formSectionHtml('minimal', $type, $variant, Locale::English));

    return (string) test()->withSession($session)->get('/_test/form-section')->getContent();
}

/**
 * The error bag as the session stores it between requests (session.serialization is json).
 *
 * @param  array<string, list<string>>  $messages
 * @return array{default: array{messages: array<string, list<string>>, format: string}}
 */
function formSectionErrors(array $messages): array
{
    return ['default' => ['messages' => $messages, 'format' => ':message']];
}

dataset('form section themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

dataset('form section layouts', [
    'contact form' => ['contact', 'form'],
    'contact split' => ['contact', 'split'],
    'call-back band' => ['callback', 'band'],
    'call-back card' => ['callback', 'card'],
    'service request form' => ['service_request', 'form'],
    'service request steps' => ['service_request', 'steps'],
    'consultation form' => ['consultation', 'form'],
    'consultation card' => ['consultation', 'card'],
]);

dataset('form section languages', [
    'Arabic' => [Locale::Arabic, ['الاسم', 'رقم الهاتف'], ['Name', 'Phone']],
    'English' => [Locale::English, ['Name', 'Phone'], ['الاسم', 'رقم الهاتف']],
]);

it('renders every form layout in every theme, wrapped, in the page language only', function (string $type, string $variant, Locale $locale, array $words, array $otherWords, string $theme): void {
    ProfessionalProfile::factory()->create();
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $sectionType = app(SectionRegistry::class)->find($type);
    $title = $sectionType?->defaults($locale, 'freelancer')['title'];
    $button = $sectionType?->defaults($locale, 'freelancer')['button_label'];

    expect(formSectionHtml($theme, $type, $variant, $locale))
        ->toMatch('/^\s*<section id="'.$type.'" data-tone="default" data-section-id="'.FORM_SECTIONS_ID.'"/')
        ->toContain(e($title), e($button), ...$words)
        ->toMatch('/<form\s+id="form-'.FORM_SECTIONS_ID.'"\s+method="POST"/')
        ->toContain('name="section_id" value="'.FORM_SECTIONS_ID.'"', 'name="locale" value="'.$locale->value.'"')
        ->not->toContain(...$otherWords);
})->with('form section layouts')->with('form section languages')->with('form section themes');

it('gives each input a real label, autocomplete and inputmode, with phone and email left-to-right', function (): void {
    $html = formSectionHtml('minimal', 'contact', 'form', Locale::Arabic, formSectionFlags('contact', ['company' => ['shown' => true]]));
    $id = 'form-'.FORM_SECTIONS_ID;

    expect($html)
        ->toContain('<label for="'.$id.'-name"', 'id="'.$id.'-name"', 'autocomplete="name"')
        ->toContain('type="email"', 'autocomplete="email"', 'inputmode="email"')
        ->toContain('type="tel"', 'autocomplete="tel"', 'inputmode="tel"', 'autocomplete="organization"')
        ->and(preg_match('/<input\s+type="tel"[^>]*dir="ltr"/s', $html))->toBe(1)
        ->and(preg_match('/<input\s+type="email"[^>]*dir="ltr"/s', $html))->toBe(1)
        ->and(preg_match('/<input\s+type="text"[^>]*name="name"[^>]*dir="auto"/s', $html))->toBe(1)
        ->and(preg_match('/<textarea[^>]*name="message"[^>]*dir="auto"[^>]*required/s', $html))->toBe(1)
        ->and(preg_match('/<input\s+type="tel"[^>]*required/s', $html))->toBe(0);
});

it('disables the button in the draft preview and says forms work once the website is published', function (string $type, string $variant, string $theme): void {
    $html = formSectionHtml($theme, $type, $variant, Locale::English, preview: true);

    expect($html)->toContain('once the website is published')
        ->and(preg_match('/<button type="submit" disabled/', $html))->toBe(1);
})->with('form section layouts')->with('form section themes');

it('keeps the button disabled on a public page until the intake endpoint exists', function (): void {
    $html = formSectionHtml('minimal', 'callback', 'card', Locale::English);

    expect($html)->toContain('action="#"')->not->toContain('once the website is published')
        ->and(preg_match('/<button type="submit" disabled/', $html))->toBe(1);
});

it('posts to the intake endpoint once its route exists, with the button enabled', function (): void {
    Route::post('/_test/forms', fn (): string => 'ok')->name('site.forms.store');
    app('router')->getRoutes()->refreshNameLookups();

    $html = formSectionHtml('minimal', 'callback', 'card', Locale::English);

    expect($html)->toContain('action="'.url('/_test/forms').'"')
        ->and(preg_match('/<button type="submit" disabled/', $html))->toBe(0)
        ->and(formSectionHtml('minimal', 'callback', 'card', Locale::English, preview: true))->toMatch('/<button type="submit" disabled/');
});

it('shows every step\'s inputs without JavaScript, and the step controls only with it', function (Locale $locale, array $titles): void {
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $questions = formSectionQuestions();
    $html = formSectionHtml('minimal', 'service_request', 'steps', $locale, section: formSectionModel('service_request', 'steps', [], $questions['ar'], $questions['en']));

    foreach (['service', 'message', 'budget', 'timeline', 'name', 'phone', 'email', 'q_qone'] as $key) {
        expect($html)->toContain('name="'.$key.'"');
    }

    expect($html)->toContain('data-form-steps="3"', 'data-form-step="0"', 'data-form-step="1"', 'data-form-step="2"', ...$titles)
        ->and($html)->not->toMatch('/data-form-step="\d"[^>]*(hidden|display:\s*none|x-cloak)/')
        ->and(preg_match_all('/<button type="button" x-cloak/', $html))->toBe(2)
        ->and($html)->toContain('aria-live="polite"')
        ->and(preg_match('/<button type="submit"[^>]*x-show="isLast\(\)"/', $html))->toBe(1);
})->with([
    'Arabic' => [Locale::Arabic, ['طلبك', 'بياناتك', 'أسئلة إضافية']],
    'English' => [Locale::English, ['Your request', 'Your details', 'A few more questions']],
]);

it('draws the steps layout in one piece when only one step has inputs', function (): void {
    $html = formSectionHtml('minimal', 'service_request', 'steps', Locale::English, formSectionFlags('service_request', [
        'service' => ['shown' => false], 'message' => ['shown' => false], 'budget' => ['shown' => false], 'timeline' => ['shown' => false],
    ]));

    expect($html)->toContain('name="name"')->not->toContain('data-form-step=');
});

it('selects the service named in the address, and ignores one it does not offer', function (): void {
    $logo = Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $site = Service::factory()->create(['name' => ['ar' => 'موقع', 'en' => 'Website']]);

    request()->query->set('service', $site->id);
    $selected = formSectionHtml('minimal', 'service_request', 'form', Locale::English);

    request()->query->set('service', 'not-a-service');
    $unknown = formSectionHtml('minimal', 'service_request', 'form', Locale::English);

    expect($selected)->toContain('<option value="'.$site->id.'" selected>Website</option>', '<option value="'.$logo->id.'" >Logo design</option>')
        ->and($unknown)->not->toContain(' selected>')
        ->and($selected)->toContain('x-on:site-request-service.window="onRequestService($event)"');
});

it('lists the custom questions after the standard fields, labelled in the page language', function (Locale $locale, array $labels): void {
    $questions = formSectionQuestions();
    $html = formSectionHtml('minimal', 'contact', 'form', $locale, section: formSectionModel('contact', 'form', [], $questions['ar'], $questions['en']));

    expect($html)->toContain(...$labels)
        ->and(strpos($html, 'name="message"'))->toBeLessThan((int) strpos($html, 'name="q_qone"'))
        ->and($html)->toMatch('/name="q_qtwo"\s+value="1"/')->toMatch('/name="q_qthree"\s+value="yes"/')->toContain('type="date"');
})->with([
    'Arabic' => [Locale::Arabic, ['ما اسم مشروعك؟', 'ما نوع العمل؟', 'شعار', 'هوية', 'نعم']],
    'English' => [Locale::English, ['What is your project called?', 'What kind of work?', 'Logo', 'Identity', 'Yes']],
]);

it('shows each error under its input with the old answers after a submit without JavaScript', function (): void {
    $errors = formSectionErrors(['phone' => ['The phone is not valid.']]);

    $html = formSectionAfterSubmit('callback', 'card', [
        'errors' => $errors,
        '_old_input' => ['section_id' => FORM_SECTIONS_ID, 'name' => 'Sara', 'phone' => 'abc'],
    ]);
    $id = 'form-'.FORM_SECTIONS_ID.'-phone';

    expect($html)->toContain('id="'.$id.'-error"', 'The phone is not valid.', 'aria-describedby="'.$id.'-error"', 'value="Sara"')
        ->and(preg_match('/<input\s+type="tel"[^>]*value="abc"[^>]*aria-invalid="true"/s', $html))->toBe(1);
});

it('leaves another form\'s errors and answers to that form', function (): void {
    $errors = formSectionErrors(['phone' => ['The phone is not valid.']]);

    $html = formSectionAfterSubmit('callback', 'card', [
        'errors' => $errors,
        '_old_input' => ['section_id' => '01janothersection0000000000', 'name' => 'Sara'],
    ]);

    expect($html)->not->toContain('The phone is not valid.', 'value="Sara"', 'aria-invalid');
});

it('shows the thank-you message, and the WhatsApp button when there is one, after a submit', function (): void {
    $sent = formSectionAfterSubmit('callback', 'card', [FormSchema::FLASH => ['section' => FORM_SECTIONS_ID, 'whatsapp' => 'https://wa.me/201001234567?text=Hi']]);
    $other = formSectionAfterSubmit('callback', 'card', [FormSchema::FLASH => ['section' => '01janothersection0000000000', 'whatsapp' => null]]);
    $unsafe = formSectionAfterSubmit('callback', 'card', [FormSchema::FLASH => ['section' => FORM_SECTIONS_ID, 'whatsapp' => 'javascript:alert(1)']]);

    expect($sent)->toContain('role="status"', 'Thank you. I will call you soon.', 'href="https://wa.me/201001234567?text=Hi"', 'Continue on WhatsApp')->not->toContain('method="POST"')
        ->and($other)->toContain('method="POST"')->not->toContain('Thank you. I will call you soon.')
        ->and($unsafe)->toContain('Thank you. I will call you soon.')->not->toContain('javascript:');
});

it('puts the form beside the owner\'s details in the split layout', function (string $theme): void {
    ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com', 'public_phone' => '+20 100 123 4567']);

    $shown = formSectionHtml($theme, 'contact', 'split', Locale::English, ['show_email' => true, 'show_phone' => true]);
    $hidden = formSectionHtml($theme, 'contact', 'split', Locale::English, ['show_email' => false, 'show_phone' => false]);

    expect($shown)->toContain('mailto:sara@example.com', 'href="tel:+201001234567"', 'Cairo, Egypt', 'href="https://wa.me/201001234567"', 'Chat on WhatsApp')
        ->and($hidden)->not->toContain('mailto:', 'tel:', 'wa.me')->toContain('Cairo, Egypt', 'name="message"');
})->with('form section themes');

it('keeps contact content saved before the form framework working', function (): void {
    $section = formSectionModel('contact', 'form');
    $section->content = [
        'en' => ['title' => 'Write to me', 'intro' => 'Any time.', 'button_label' => 'Go', 'success_message' => 'Thanks', 'show_email' => true, 'show_phone' => false],
    ];

    $html = formSectionHtml('minimal', 'contact', 'form', Locale::English, section: $section);

    expect($html)->toContain('Write to me', 'Go', 'name="name"', 'name="email"', 'name="phone"', 'name="message"')
        ->not->toContain('name="company"', 'name="consent"');
});

it('starts every form type with defaults that pass its own rules and keep a way to reply', function (string $type, Locale $locale): void {
    $sectionType = app(SectionRegistry::class)->find($type);
    assert($sectionType instanceof FormSectionType);
    $defaults = $sectionType->defaults($locale, 'freelancer');

    expect(Validator::make($defaults, $sectionType->rules())->passes())->toBeTrue()
        ->and($sectionType->fieldSettings()->keepsReplyChannel($defaults['fields']))->toBeTrue()
        ->and($defaults['fields']['name'])->toBe(['shown' => true, 'required' => true]);
})->with(['contact', 'callback', 'service_request', 'consultation'])->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

it('refuses field settings without a required phone or email, and says why', function (string $type, array $flags, bool $passes): void {
    app()->setLocale('en');
    $sectionType = app(SectionRegistry::class)->find($type);
    assert($sectionType instanceof FormSectionType);
    $validator = Validator::make(['fields' => $flags], $sectionType->rules());

    expect($validator->passes())->toBe($passes);

    if (! $passes) {
        expect($validator->errors()->first('fields'))->toBe(__('editor.form_fields.reply_channel'));
    }
})->with([
    'contact with neither required' => ['contact', ['email' => ['shown' => true, 'required' => false], 'phone' => ['shown' => true, 'required' => false]], false],
    'contact with the email hidden and the phone optional' => ['contact', ['email' => ['shown' => false, 'required' => true], 'phone' => ['shown' => true, 'required' => false]], false],
    'contact with the phone required' => ['contact', ['email' => ['shown' => false, 'required' => false], 'phone' => ['shown' => true, 'required' => true]], true],
    'consultation with the phone optional' => ['consultation', ['phone' => ['shown' => true, 'required' => false]], false],
    'a call-back, whose phone is locked on' => ['callback', ['phone' => ['shown' => false, 'required' => false]], true],
]);

it('keeps the name and a call-back\'s phone shown and required whatever is posted', function (): void {
    $callback = app(SectionRegistry::class)->find('callback');
    assert($callback instanceof FormSectionType);

    $clean = $callback->sanitize(['fields' => [
        'name' => ['shown' => '0', 'required' => '0'],
        'phone' => ['shown' => '0', 'required' => '0'],
        'email' => ['shown' => '0', 'required' => '1'],
        'unknown' => ['shown' => '1', 'required' => '1'],
    ]]);

    expect($clean['fields'])->toEqual([
        'name' => ['shown' => true, 'required' => true],
        'phone' => ['shown' => true, 'required' => true],
        'time_window' => ['shown' => true, 'required' => false],
        'preferred_day' => ['shown' => false, 'required' => false],
        'email' => ['shown' => false, 'required' => false],
        'message' => ['shown' => false, 'required' => false],
        'consent' => ['shown' => false, 'required' => false],
    ]);
});

it('accepts 2 to 10 options for a custom choice, and up to 5 questions', function (array $questions, bool $passes): void {
    $contact = app(SectionRegistry::class)->find('contact');

    expect(Validator::make(['questions' => $questions], (array) $contact?->rules())->passes())->toBe($passes);
})->with([
    'a choice with two options' => [[['type' => 'choice', 'label' => 'Pick', 'options' => "One\nTwo", 'required' => '1']], true],
    'a choice with one option' => [[['type' => 'choice', 'label' => 'Pick', 'options' => "One\n\n", 'required' => '1']], false],
    'a choice with eleven options' => [[['type' => 'choice', 'label' => 'Pick', 'options' => implode("\n", range(1, 11))]], false],
    'a short answer without options' => [[['type' => 'short_text', 'label' => 'Name your project', 'options' => '']], true],
    'an unknown type' => [[['type' => 'signature', 'label' => 'Sign']], false],
    'a question without a label' => [[['type' => 'date', 'label' => '']], false],
    'six questions' => [array_fill(0, 6, ['type' => 'yes_no', 'label' => 'Sure?']), false],
]);

it('stores the schemas of the visible form sections for publishing, keyed by section', function (): void {
    $contact = formSectionModel('contact', 'form', id: '01jcontactsection0000000000');
    $hidden = formSectionModel('callback', 'card', id: '01jhiddensection00000000000');
    $hidden->is_visible = false;
    $hero = formSectionModel('hero', 'centered', id: '01jherosection0000000000000');

    $schemas = app(FormSchemas::class)->forPublishing([$contact, $hidden, $hero], [Locale::English, Locale::Arabic]);

    expect(array_keys($schemas))->toBe(['01jcontactsection0000000000'])
        ->and($schemas['01jcontactsection0000000000']['form_type'])->toBe('contact')
        ->and($schemas['01jcontactsection0000000000']['locales'])->toBe(['en', 'ar'])
        ->and(json_decode((string) json_encode($schemas), true))->toEqual($schemas);
});

it('draws a published page\'s form from the snapshot\'s schema, not from the live catalog', function (): void {
    $retired = Service::factory()->create(['name' => ['ar' => 'خدمة قديمة', 'en' => 'Retired service']]);
    $section = formSectionModel('service_request', 'form');
    $snapshot = app(FormSchemas::class)->forPublishing([$section], [Locale::Arabic, Locale::English]);
    $retired->forceFill(['is_active' => false])->save();

    expect(formSectionHtml('minimal', 'service_request', 'form', Locale::English, section: $section))->not->toContain('Retired service');

    app(FormSchemas::class)->usePublished([...$snapshot, 'broken' => ['fields' => 'nope']]);

    expect(formSectionHtml('minimal', 'service_request', 'form', Locale::English, section: $section))->toContain('Retired service');
});

it('builds a WhatsApp link only from an international number, with the request summed up', function (): void {
    $schema = FormSchema::fromArray(app(FormSchemas::class)->forPublishing([formSectionModel('callback', 'card')], [Locale::English])[FORM_SECTIONS_ID]);
    $answers = $schema->answers(['name' => 'Sara', 'phone' => '+20 100 123 4567', 'time_window' => 'evening'], Locale::English);
    $message = WhatsAppSummary::message($schema, $answers, Locale::English);

    expect($message)->toBe("Hello, I have just sent you a call-back request through your website.\nName: Sara\nPhone: +20 100 123 4567\nBest time to call: Evening")
        ->and(WhatsAppSummary::link('+20 100 123 4567', 'Hi there'))->toBe('https://wa.me/201001234567?text=Hi%20there')
        ->and(WhatsAppSummary::link('٠٠٢٠١٠٠١٢٣٤٥٦٧'))->toBe('https://wa.me/201001234567')
        ->and(WhatsAppSummary::link('01001234567'))->toBeNull()
        ->and(WhatsAppSummary::link('+20 1'))->toBeNull()
        ->and(WhatsAppSummary::link(null))->toBeNull();
});

/**
 * Field flags from a form's defaults with some fields changed, merged into both languages.
 *
 * @param  array<string, array{shown?: bool, required?: bool}>  $changes
 * @return array{fields: array<string, array{shown: bool, required: bool}>}
 */
function formSectionFlags(string $type, array $changes): array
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
 * Four custom questions (a short answer, a choice, a yes/no and a date), as each language stores them.
 *
 * @return array{ar: array{questions: list<array<string, mixed>>}, en: array{questions: list<array<string, mixed>>}}
 */
function formSectionQuestions(): array
{
    $questions = static fn (array $texts): array => ['questions' => [
        ['id' => 'qone', 'type' => 'short_text', 'label' => $texts[0], 'options' => '', 'required' => true],
        ['id' => 'qtwo', 'type' => 'choice', 'label' => $texts[1], 'options' => $texts[2], 'required' => false],
        ['id' => 'qthree', 'type' => 'yes_no', 'label' => $texts[3], 'options' => '', 'required' => false],
        ['id' => 'qfour', 'type' => 'date', 'label' => $texts[4], 'options' => '', 'required' => false],
    ]];

    return [
        'ar' => $questions(['ما اسم مشروعك؟', 'ما نوع العمل؟', "شعار\nهوية", 'هل لديك موقع؟', 'متى نبدأ؟']),
        'en' => $questions(['What is your project called?', 'What kind of work?', "Logo\nIdentity", 'Do you have a website?', 'When do we start?']),
    ];
}
