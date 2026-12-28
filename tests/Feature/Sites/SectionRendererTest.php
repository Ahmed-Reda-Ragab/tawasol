<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;
use App\Modules\Sites\DTOs\RenderedSection;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Tests\Fixtures\Sites\FaqSection;

beforeEach(function (): void {
    View::addLocation(base_path('tests/Fixtures/views'));

    $registry = new SectionRegistry;
    $registry->register(new FaqSection(['list', 'grid', 'cards'], version: 2));
    $this->app->instance(SectionRegistry::class, $registry);

    Log::spy();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function storedSection(array $attributes = []): PageSection
{
    return (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'website_id' => '01JTESTWEBSITE0000000000000',
        'type' => 'faq',
        'variant' => 'list',
        'schema_version' => 2,
        'content' => ['ar' => ['title' => 'أسئلة'], 'en' => ['title' => 'Questions']],
        'is_visible' => true,
        ...$attributes,
    ]);
}

function siteIn(Locale $locale): SiteContext
{
    return new SiteContext($locale, new ProfileCard('Mona', null, null, null, null, null, null, null, []));
}

it('renders the theme view of the section in the page language', function (Locale $locale, string $title): void {
    $html = app(SectionRenderer::class)->render('fixture', storedSection(), siteIn($locale))?->toHtml();

    expect($html)->toBe('<section id="faq" lang="'.$locale->value.'">'.$title.' by Mona</section>'."\n");
})->with([
    'Arabic' => [Locale::Arabic, 'أسئلة'],
    'English' => [Locale::English, 'Questions'],
]);

it('upgrades content saved with an older schema version before rendering', function (): void {
    $section = storedSection(['schema_version' => 1, 'content' => ['en' => ['heading' => 'Old FAQ']]]);

    expect(app(SectionRenderer::class)->render('fixture', $section, siteIn(Locale::English))?->toHtml())
        ->toContain('Old FAQ by Mona');
});

it('skips and logs a section it cannot render safely', function (string $template, array $attributes, string $reason): void {
    expect(app(SectionRenderer::class)->render($template, storedSection($attributes), siteIn(Locale::English)))->toBeNull();

    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message, array $context): bool => $message === 'Website section skipped: '.$reason
            && $context['section_id'] === '01JTESTSECTION0000000000000',
    );
})->with([
    'unknown type' => ['fixture', ['type' => 'carousel'], 'unknown type'],
    'unknown variant' => ['fixture', ['variant' => 'masonry'], 'unknown variant'],
    'content from a newer schema' => ['fixture', ['schema_version' => 3], 'content newer than its type'],
    'neither the theme nor the shared views have the variant' => ['fixture', ['variant' => 'grid'], 'template has no view'],
    'neither the theme nor the shared views have the section' => ['minimal', [], 'template has no view'],
    'template key with a path' => ['../fixture', [], 'invalid template'],
]);

it('renders visible sections in order and leaves hidden ones out without logging', function (): void {
    $html = app(SectionRenderer::class)->renderPage('fixture', [
        storedSection(['content' => ['en' => ['title' => 'First']]]),
        storedSection(['content' => ['en' => ['title' => 'Hidden']], 'is_visible' => false]),
        storedSection(['content' => ['en' => ['title' => 'Second']]]),
    ], siteIn(Locale::English))->toHtml();

    expect($html)->toContain('First')->toContain('Second')->not->toContain('Hidden')
        ->and(strpos($html, 'First'))->toBeLessThan(strpos($html, 'Second'));

    Log::shouldNotHaveReceived('warning');
});

it('falls back to the shared view when the theme has none of its own', function (): void {
    expect(app(SectionRenderer::class)->render('fixture', storedSection(['variant' => 'cards']), siteIn(Locale::English))?->toHtml())
        ->toBe('<section id="faq" data-tone="default">Shared: Questions by Mona</section>'."\n");

    Log::shouldNotHaveReceived('warning');
});

it('prefers the theme\'s own view to the shared one', function (): void {
    expect(app(SectionRenderer::class)->render('override', storedSection(['variant' => 'cards']), siteIn(Locale::English))?->toHtml())
        ->toBe('<section id="faq">Override: Questions</section>'."\n");
});

it('anchors repeated sections of a type in page order, counting only the ones it renders', function (): void {
    $sections = app(SectionRenderer::class)->renderSections('fixture', [
        storedSection(['content' => ['en' => ['title' => 'First']]]),
        storedSection(['is_visible' => false]),
        storedSection(['variant' => 'masonry']),
        storedSection(['content' => ['en' => ['title' => 'Second']]]),
        storedSection(['variant' => 'cards', 'content' => ['en' => ['title' => 'Third']]]),
    ], siteIn(Locale::English));

    expect(array_map(fn (RenderedSection $section): string => $section->anchor, $sections))->toBe(['faq', 'faq-2', 'faq-3'])
        ->and($sections[1]->html->toHtml())->toContain('<section id="faq-2"', 'Second')
        ->and($sections[2]->html->toHtml())->toContain('<section id="faq-3"', 'Third');
});

it('passes the stored tone to the view, and the default tone for any other value', function (mixed $tone, string $expected): void {
    expect(app(SectionRenderer::class)->render('fixture', storedSection(['variant' => 'cards', 'settings' => ['tone' => $tone]]), siteIn(Locale::English))?->toHtml())
        ->toContain('data-tone="'.$expected.'"');
})->with([
    'alt' => ['alt', 'alt'],
    'inverted' => ['inverted', 'inverted'],
    'brand' => ['brand', 'brand'],
    'an unknown tone' => ['"><script>', 'default'],
    'not text' => [1, 'default'],
]);
