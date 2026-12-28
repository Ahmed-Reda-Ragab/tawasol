<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Services\SectionForm;
use Illuminate\Support\Facades\Validator;
use Tests\Fixtures\Sites\FaqSection;
use Tests\Fixtures\Sites\ShowcaseSection;

/**
 * @param  array<string, mixed>  $input
 * @param  list<Locale>  $locales
 * @return array<string, list<string>>
 */
function sectionFormErrors(array $input, array $locales): array
{
    $form = new SectionForm;
    $type = new FaqSection;

    return Validator::make($input, $form->rules($type, $locales), [], $form->attributes($type, $locales))
        ->errors()
        ->toArray();
}

it('validates the fields once per website language', function (): void {
    $errors = sectionFormErrors(
        ['content' => ['ar' => ['title' => 'أسئلة'], 'en' => ['title' => '']]],
        [Locale::Arabic, Locale::English],
    );

    expect(array_keys($errors))->toBe(['content.en.title']);
});

it('rejects content in a language the website does not use', function (): void {
    $errors = sectionFormErrors(
        ['content' => ['ar' => ['title' => 'أسئلة'], 'en' => ['title' => 'Questions']]],
        [Locale::Arabic],
    );

    expect(array_keys($errors))->toBe(['content']);
});

it('names fields by label and language in error messages', function (): void {
    app()->setLocale('en');

    $errors = sectionFormErrors(['content' => ['en' => ['title' => '']]], [Locale::English]);

    expect($errors['content.en.title'][0])->toContain('title (English)');
});

it('names a shared field without a language, since it is entered once', function (): void {
    app()->setLocale('en');
    $form = new SectionForm;
    $type = new ShowcaseSection;
    $locales = [Locale::Arabic, Locale::English];

    $errors = Validator::make(
        ['content' => ['ar' => ['title' => 'أعمالي', 'link' => 'javascript:alert(1)'], 'en' => ['title' => 'My work']]],
        $form->rules($type, $locales),
        [],
        $form->attributes($type, $locales),
    )->errors();

    expect($errors->first('content.ar.link'))->toContain(__('sections.fields.button_label'))
        ->not->toContain('(العربية)');
});

it('keeps only the website languages and cleans each one', function (): void {
    $clean = (new SectionForm)->sanitize(new FaqSection, [
        'ar' => ['title' => 'أسئلة', 'intro' => '<p>مرحبا<script>x()</script></p>'],
        'en' => ['title' => 'Questions'],
    ], [Locale::Arabic]);

    expect($clean)->toHaveKeys(['ar'])
        ->not->toHaveKey('en')
        ->and($clean['ar']['intro'])->toBe('<p>مرحبا</p>');
});

it('renders one set of fields per language in language tabs', function (): void {
    app()->setLocale('en');

    $html = (string) $this->blade('<x-sections.form :type="$type" :content="$content" :locales="$locales" />', [
        'type' => new FaqSection,
        'content' => ['ar' => ['title' => 'أسئلة'], 'en' => ['title' => 'Questions']],
        'locales' => [Locale::Arabic, Locale::English],
    ]);

    expect($html)
        ->toContain('role="tablist"')
        ->toContain('name="content[ar][title]"', 'name="content[en][title]"')
        ->toContain('value="أسئلة"', 'value="Questions"')
        ->toContain('name="content[ar][align]"', 'name="content[ar][numbered]"')
        ->not->toContain('name="content[en][align]"', 'name="content[en][numbered]"');
});

it('renders a single language without tabs', function (): void {
    $html = (string) $this->blade('<x-sections.form :type="$type" :locales="$locales" />', [
        'type' => new FaqSection,
        'locales' => [Locale::English],
    ]);

    expect($html)
        ->not->toContain('role="tablist"')
        ->toContain('name="content[en][title]"')
        ->not->toContain('content[ar]');
});

/**
 * @param  array<string, mixed>  $arabic
 * @param  array<string, mixed>  $english
 * @return array<string, array<string, mixed>>
 */
function showcaseSanitized(array $arabic, array $english): array
{
    return (new SectionForm)->sanitize(new ShowcaseSection, ['ar' => $arabic, 'en' => $english], [Locale::Arabic, Locale::English]);
}

/**
 * @param  array<string, mixed>  $arabic
 * @param  array<string, mixed>  $english
 * @return array<string, list<string>>
 */
function showcaseErrors(array $arabic, array $english): array
{
    $form = new SectionForm;
    $type = new ShowcaseSection;
    $locales = [Locale::Arabic, Locale::English];

    return Validator::make(['content' => ['ar' => $arabic, 'en' => $english]], $form->rules($type, $locales), [], $form->attributes($type, $locales))
        ->errors()
        ->toArray();
}

it('copies shared values from the first language into every language', function (): void {
    $photo = '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15';

    $clean = showcaseSanitized(
        ['title' => 'أعمالي', 'link' => ' https://example.com/work ', 'years' => '7', 'photo' => $photo],
        ['title' => 'My work'],
    );

    expect($clean['en'])->toMatchArray(['title' => 'My work', 'link' => 'https://example.com/work', 'years' => 7, 'photo' => $photo])
        ->and($clean['ar'])->toMatchArray(['title' => 'أعمالي', 'link' => 'https://example.com/work', 'years' => 7, 'photo' => $photo]);
});

it('overwrites a different shared value sent in another language', function (): void {
    $clean = showcaseSanitized(
        ['title' => 'أعمالي', 'link' => '#contact', 'years' => '7'],
        ['title' => 'My work', 'link' => 'javascript:alert(1)', 'years' => '99', 'photo' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15'],
    );

    expect($clean['en'])->toBe(['title' => 'My work', 'link' => '#contact', 'years' => 7]);
});

it('matches repeater items of other languages by id, in the order of the first language', function (): void {
    $clean = showcaseSanitized(
        ['faqs' => [['id' => 'second', 'question' => 'ثانيًا؟', 'icon' => 'phone'], ['id' => 'first', 'question' => 'أولًا؟', 'icon' => 'globe']]],
        ['faqs' => [['id' => 'first', 'question' => 'First?', 'icon' => 'lock'], ['id' => 'second', 'question' => 'Second?']]],
    );

    expect($clean['en']['faqs'])->toBe([
        ['id' => 'second', 'question' => 'Second?', 'icon' => 'phone'],
        ['id' => 'first', 'question' => 'First?', 'icon' => 'globe'],
    ])->and($clean['ar']['faqs'])->toBe([
        ['id' => 'second', 'question' => 'ثانيًا؟', 'icon' => 'phone'],
        ['id' => 'first', 'question' => 'أولًا؟', 'icon' => 'globe'],
    ]);
});

it('matches repeater items without ids by position and gives each a new id shared by every language', function (): void {
    $clean = showcaseSanitized(
        ['faqs' => [['question' => 'أولًا؟', 'icon' => 'globe'], ['question' => 'ثانيًا؟', 'icon' => 'phone']]],
        ['faqs' => [['question' => 'First?'], ['question' => 'Second?']]],
    );

    $ids = array_column($clean['ar']['faqs'], 'id');

    expect($ids)->toHaveCount(2)
        ->each->toMatch('/^[0-9a-z]{26}$/')
        ->and($ids[0])->not->toBe($ids[1])
        ->and($clean['en']['faqs'])->toBe([
            ['id' => $ids[0], 'question' => 'First?', 'icon' => 'globe'],
            ['id' => $ids[1], 'question' => 'Second?', 'icon' => 'phone'],
        ]);
});

it('keeps the translations of existing items when a new item is added before them', function (): void {
    $clean = showcaseSanitized(
        ['faqs' => [['question' => 'جديد؟', 'icon' => 'bell'], ['id' => 'kept', 'question' => 'قديم؟', 'icon' => 'globe']]],
        ['faqs' => [['id' => 'kept', 'question' => 'Old?']]],
    );

    expect($clean['en']['faqs'][0])->toMatchArray(['question' => null, 'icon' => 'bell'])
        ->and($clean['en']['faqs'][0]['id'])->toBe($clean['ar']['faqs'][0]['id'])->not->toBe('kept')
        ->and($clean['en']['faqs'][1])->toBe(['id' => 'kept', 'question' => 'Old?', 'icon' => 'globe']);
});

it('drops items that exist only in another language', function (): void {
    $clean = showcaseSanitized(
        ['faqs' => [['id' => 'shared', 'question' => 'مشترك؟']]],
        ['faqs' => [['id' => 'shared', 'question' => 'Shared?'], ['id' => 'stray', 'question' => 'Only in English?'], ['question' => 'Also only in English?']]],
    );

    expect($clean['en']['faqs'])->toBe([['id' => 'shared', 'question' => 'Shared?', 'icon' => null]]);
});

it('leaves translated item fields empty in a language that has no such item', function (): void {
    $clean = showcaseSanitized(
        ['gallery' => [
            ['id' => 'one', 'image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15', 'caption' => 'الأولى', 'alt' => 'صورة أولى'],
            ['id' => 'two', 'image' => '0b9a2f4c-1e6d-4c3b-8a7f-5d2e9c1b3a60', 'caption' => 'الثانية'],
        ]],
        ['gallery' => [['id' => 'one', 'image' => 'not-copied', 'caption' => 'First', 'alt' => 'First photo']]],
    );

    expect($clean['en']['gallery'])->toBe([
        ['id' => 'one', 'image' => '9d3c5b1e-7f43-4a8e-9c71-3a6f2b0d4e15', 'caption' => 'First', 'alt' => 'First photo'],
        ['id' => 'two', 'image' => '0b9a2f4c-1e6d-4c3b-8a7f-5d2e9c1b3a60', 'caption' => null, 'alt' => null],
    ]);
});

it('removes a shared value or list from every language when the first language has none', function (): void {
    $clean = showcaseSanitized(
        ['title' => 'أعمالي'],
        ['title' => 'My work', 'link' => '#contact', 'faqs' => [['id' => 'stray', 'question' => 'Only in English?']]],
    );

    expect($clean['en'])->toBe(['title' => 'My work']);
});

it('validates shared values in the first language only', function (): void {
    $errors = showcaseErrors(
        ['title' => 'أعمالي', 'link' => 'javascript:alert(1)', 'years' => '-1', 'faqs' => [['question' => 'لماذا؟', 'icon' => 'rocket']], 'gallery' => [['caption' => 'بلا صورة']]],
        ['title' => 'My work', 'link' => 'javascript:alert(1)', 'years' => '-1', 'faqs' => [['question' => 'Why?', 'icon' => 'rocket']], 'gallery' => [['caption' => 'No image']]],
    );

    expect(array_keys($errors))->toBe(['content.ar.link', 'content.ar.years', 'content.ar.faqs.0.icon', 'content.ar.gallery.0.image']);
});

it('does not require shared values in other languages but still requires their translations', function (): void {
    $errors = showcaseErrors(
        ['title' => 'أعمالي', 'link' => '#contact', 'faqs' => [['question' => 'لماذا؟']]],
        ['title' => '', 'faqs' => [['question' => '']]],
    );

    expect(array_keys($errors))->toBe(['content.en.title', 'content.en.faqs.0.question']);
});

it('rejects item ids that are not up to 26 letters and digits, in every language', function (string $id): void {
    $errors = showcaseErrors(
        ['title' => 'أعمالي', 'link' => '#contact', 'faqs' => [['id' => $id, 'question' => 'لماذا؟']]],
        ['title' => 'My work', 'faqs' => [['id' => $id, 'question' => 'Why?']]],
    );

    expect(array_keys($errors))->toBe(['content.ar.faqs.0.id', 'content.en.faqs.0.id']);
})->with([
    'a dash' => ['01jf-x'],
    'too long' => [str_repeat('a', 27)],
]);

it('names repeater item fields by label, item position and language in error messages', function (): void {
    app()->setLocale('en');

    $errors = showcaseErrors(
        ['title' => 'أعمالي', 'link' => '#contact', 'faqs' => [['question' => 'لماذا؟'], ['question' => 'كيف؟']]],
        ['title' => 'My work', 'faqs' => [['question' => 'Why?'], ['question' => '']]],
    );

    expect($errors['content.en.faqs.1.question'][0])->toContain('title in item 2 (English)');
});
