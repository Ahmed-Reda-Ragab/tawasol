<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\Fields\GalleryField;
use App\Modules\Sites\DTOs\Fields\IconField;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\NumberField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\RichTextField;
use App\Modules\Sites\DTOs\Fields\SelectField;
use App\Modules\Sites\DTOs\Fields\ServicesField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;

/**
 * @return list<string>
 */
function fieldRuleErrors(Field $field, mixed $value): array
{
    return array_keys(Validator::make([$field->key => $value], $field->rules())->errors()->toArray());
}

it('translates only text, and lists whose items have text', function (Field $field, bool $translatable): void {
    expect($field->translatable())->toBe($translatable);
})->with([
    'text' => [new TextField('title', 'sections.fields.title'), true],
    'textarea' => [new TextareaField('intro', 'sections.fields.intro'), true],
    'rich text' => [new RichTextField('body', 'sections.fields.body'), true],
    'image' => [new ImageField('photo', 'sections.fields.image'), false],
    'toggle' => [new ToggleField('show_photo', 'sections.fields.show_photo'), false],
    'select' => [new SelectField('align', 'sections.fields.title', ['start' => 'sections.fields.title']), false],
    'number' => [new NumberField('years', 'sections.fields.title'), false],
    'icon' => [new IconField('icon', 'sections.fields.title'), false],
    'url' => [new UrlField('link', 'sections.fields.title'), false],
    'a list with text' => [new RepeaterField('faqs', 'sections.fields.body', [new TextField('question', 'sections.fields.title')]), true],
    'a list of images only' => [new RepeaterField('logos', 'sections.fields.body', [new ImageField('image', 'sections.fields.image')]), false],
    'a gallery' => [new GalleryField('gallery', 'sections.fields.body'), true],
    'services' => [new ServicesField('services', 'sections.fields.title'), false],
]);

it('accepts only whole numbers within min and max by default', function (mixed $value, array $failing): void {
    expect(fieldRuleErrors(new NumberField('years', 'sections.fields.title', min: 0, max: 10), $value))->toBe($failing);
})->with([
    'in range' => ['5', []],
    'the minimum' => [0, []],
    'below the minimum' => ['-1', ['years']],
    'above the maximum' => ['11', ['years']],
    'a decimal' => ['2.5', ['years']],
    'not a number' => ['seven', ['years']],
]);

it('accepts decimals up to the allowed places', function (string $value, array $failing): void {
    expect(fieldRuleErrors(new NumberField('rating', 'sections.fields.title', min: 0, max: 5, decimals: 1), $value))->toBe($failing);
})->with([
    'one place' => ['4.5', []],
    'a whole number' => ['4', []],
    'two places' => ['4.55', ['rating']],
    'above the maximum' => ['5.5', ['rating']],
]);

it('stores numbers as numbers, and nothing for an empty value', function (): void {
    expect((new NumberField('years', 'sections.fields.title'))->sanitize('7'))->toBe(7)
        ->and((new NumberField('rating', 'sections.fields.title', decimals: 2))->sanitize('4.50'))->toBe(4.5)
        ->and((new NumberField('years', 'sections.fields.title'))->sanitize(''))->toBeNull();
});

it('accepts only icons from the curated list', function (string $icon, array $failing): void {
    expect(fieldRuleErrors(new IconField('icon', 'sections.fields.title'), $icon))->toBe($failing);
})->with([
    'a listed icon' => ['phone', []],
    'an unknown icon' => ['rocket', ['icon']],
    'an interface-only icon' => ['menu', ['icon']],
]);

it('offers only icons that the icon component can draw', function (): void {
    foreach ((new IconField('icon', 'sections.fields.title'))->icons() as $icon) {
        expect((string) $this->blade('<x-ui.icon :name="$name" />', ['name' => $icon]))->toContain('<svg');
    }
});

it('accepts web, email, phone and same-page links', function (string $url): void {
    expect(fieldRuleErrors(new UrlField('link', 'sections.fields.title'), $url))->toBe([]);
})->with([
    'https' => ['https://example.com/work?page=2#top'],
    'http' => ['http://example.com'],
    'upper-case https' => ['HTTPS://EXAMPLE.COM'],
    'an Arabic domain' => ['https://مثال.مصر'],
    'surrounding spaces' => ['  https://example.com  '],
    'mailto' => ['mailto:hello@example.com?subject=Hello'],
    'tel' => ['tel:+20 100 123-4567'],
    'an anchor' => ['#contact-form'],
    'the anchor of a section type with an underscore' => ['#service_request-2'],
]);

it('rejects scripts, data and every other kind of link', function (string $url): void {
    expect(fieldRuleErrors(new UrlField('link', 'sections.fields.title'), $url))->toBe(['link']);
})->with([
    'javascript' => ['javascript:alert(1)'],
    'javascript in mixed case' => ['JaVaScRiPt:alert(1)'],
    'javascript after spaces' => ["  \tjavascript:alert(1)"],
    'data' => ['data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='],
    'vbscript' => ['vbscript:msgbox(1)'],
    'another scheme' => ['ftp://example.com/file'],
    'a scheme-relative URL' => ['//example.com'],
    'a relative path' => ['/about'],
    'an anchor with a space' => ['#contact form'],
    'mailto without an address' => ['mailto:'],
    'tel without digits' => ['tel:+'],
    'longer than 2048 characters' => ['https://example.com/'.str_repeat('a', 2030)],
]);

it('explains a refused link as an invalid URL', function (): void {
    app()->setLocale('en');

    $errors = Validator::make(['link' => 'javascript:alert(1)'], (new UrlField('link', 'sections.fields.title'))->rules())->errors();

    expect($errors->first('link'))->toBe('The link field must be a valid URL.');
});

it('stores links trimmed, and nothing for a blank one', function (): void {
    $field = new UrlField('link', 'sections.fields.title');

    expect($field->sanitize('  https://example.com  '))->toBe('https://example.com')
        ->and($field->sanitize('   '))->toBeNull();
});

it('requires an image in every gallery item and limits its texts and size', function (array $items, array $failing): void {
    expect(fieldRuleErrors(new GalleryField('gallery', 'sections.fields.body'), $items))->toBe($failing);
})->with([
    'valid' => [[['id' => '01jfq0', 'image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15', 'caption' => 'Studio', 'alt' => 'A desk by a window']], []],
    'no image' => [[['caption' => 'Studio']], ['gallery.0.image']],
    'an image that is not a uuid' => [[['image' => 'studio.jpg']], ['gallery.0.image']],
    'a caption too long' => [[['image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15', 'caption' => str_repeat('a', 161)]], ['gallery.0.caption']],
    'an alt text too long' => [[['image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15', 'alt' => str_repeat('a', 161)]], ['gallery.0.alt']],
    'an item that is not a list' => [['studio.jpg'], ['gallery.0', 'gallery.0.image']],
    '25 images' => [array_fill(0, 25, ['image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15']), ['gallery']],
]);

it('stores each list item with its valid id and every declared field, and nothing else', function (): void {
    $field = new RepeaterField('faqs', 'sections.fields.body', [
        new TextField('question', 'sections.fields.title'),
        new ToggleField('open', 'sections.fields.show_photo'),
    ]);

    $clean = $field->sanitize([
        ['id' => '01jfq0', 'question' => 'Why?', 'open' => '1', 'injected' => '<b>not a field</b>'],
        ['id' => 'not valid!', 'question' => 'How?'],
        'not an item',
    ]);

    expect($clean)->toBe([
        ['id' => '01jfq0', 'question' => 'Why?', 'open' => true],
        ['question' => 'How?', 'open' => false],
    ]);
});

it('stores picked services as distinct valid ids, and a single choice as an id or nothing', function (): void {
    expect((new ServicesField('services', 'sections.fields.title'))->sanitize(['01jb', '01ja', '01jb', '../x', 7, null]))->toBe(['01jb', '01ja'])
        ->and((new ServicesField('services', 'sections.fields.title'))->sanitize('01ja'))->toBe([])
        ->and((new ServicesField('pick', 'sections.fields.title', multiple: false))->sanitize('01ja'))->toBe('01ja')
        ->and((new ServicesField('pick', 'sections.fields.title', multiple: false))->sanitize(['01ja']))->toBeNull();
});

it('asks a list for its smallest count in the first language only, which the others follow', function (): void {
    $process = app(SectionRegistry::class)->find('process');
    $rules = app(SectionForm::class)->rules($process, [Locale::Arabic, Locale::English]);
    $step = static fn (string $title): array => ['icon' => 'bolt', 'title' => $title];

    expect(Validator::make(['content' => ['ar' => ['items' => [$step('أ'), $step('ب')]], 'en' => ['items' => [$step('A')]]]], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['content' => ['ar' => ['items' => [$step('أ')]], 'en' => ['items' => [$step('A'), $step('B')]]]], $rules)->errors()->keys())->toBe(['content.ar.items']);
});
