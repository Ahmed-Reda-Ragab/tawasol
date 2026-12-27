<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Services\SectionForm;
use Illuminate\Support\Facades\Validator;
use Tests\Fixtures\Sites\FaqSection;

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
        ->toContain('name="content[en][align]"', 'name="content[en][numbered]"');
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
