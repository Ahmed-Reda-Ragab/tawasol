<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Support\Facades\Validator;

/*
 * The process section (P2-19): two to eight steps, each with an icon, a title and a line of
 * text, numbered along a connecting line or set as cards.
 */

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders a process section in one layout, starting from its defaults.
 *
 * @param  array<string, mixed>  $content
 */
function processHtml(array $content = [], string $variant = 'steps', Locale $locale = Locale::English, string $theme = 'without-views', bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('process');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'process',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $type?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => null,
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview))?->toHtml();
}

/**
 * A list of steps, each with a title.
 *
 * @return list<array{icon: string, title: string, text: string}>
 */
function processSteps(int $count): array
{
    return array_map(fn (int $position): array => ['icon' => 'bolt', 'title' => "Step title {$position}", 'text' => ''], range(1, $count));
}

it('shows its starting steps in order, numbered, in the page language', function (string $variant, Locale $locale, array $titles, string $theme): void {
    $html = processHtml(variant: $variant, locale: $locale, theme: $theme);

    expect(substr_count($html, 'data-step'))->toBe(4)
        ->and($html)->toContain('<ol', '<bdi>', ...$titles);

    $positions = array_map(fn (string $title): int|false => mb_strpos($html, $title), $titles);
    expect($positions)->toBe(collect($positions)->sort()->values()->all());
})->with(['steps', 'cards'])->with([
    'Arabic' => [Locale::Arabic, ['جلسة تعارف', 'خطة واضحة', 'التنفيذ', 'التسليم والدعم']],
    'English' => [Locale::English, ['Discovery call', 'A clear plan', 'The work', 'Delivery and support']],
])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('joins the steps with a line placed by logical properties, and none after the last step of a row', function (): void {
    preg_match_all('#<li\s+data-step\s+class="([^"]*)"#', processHtml(['items' => processSteps(6)]), $steps);

    expect($steps[1])->toHaveCount(6)
        ->and($steps[1][0])->toContain('before:start-7', 'lg:after:start-17', 'lg:after:-end-7')->not->toMatch('/\b(left|right)-/')
        ->and($steps[1][3])->toContain('before:start-7')->not->toContain('lg:after:')
        ->and($steps[1][5])->not->toContain('before:', 'lg:after:');
});

it('draws each step\'s icon, and a neutral mark for an icon the set no longer has', function (string $variant): void {
    $html = processHtml(['items' => [
        ['icon' => 'star', 'title' => 'Starred', 'text' => 'With a star'],
        ['icon' => 'retired-icon', 'title' => 'Kept anyway', 'text' => ''],
        ['icon' => 'heart', 'title' => '', 'text' => 'No title, left out'],
    ]], $variant);

    expect($html)->toContain('Starred', 'With a star', 'Kept anyway', 'M12 3.2 14.13 9.76', 'M9 12.75 11.25 15 15 9.75')
        ->not->toContain('No title, left out', 'M12 20.25s-8.25-4.6');
})->with(['steps', 'cards']);

it('is left out without steps, except in the preview', function (string $variant): void {
    expect(processHtml(['items' => []], $variant))->toBe('')
        ->and(processHtml(['items' => []], $variant, preview: true))->toContain('Add items in the editor');
})->with(['steps', 'cards']);

it('escapes the owner\'s words', function (string $variant): void {
    expect(processHtml(['items' => [['icon' => 'bolt', 'title' => '<img src=x onerror=alert(1)>', 'text' => '<script>x()</script>'], ...processSteps(1)]], $variant))
        ->toContain('&lt;img src=x onerror=alert(1)&gt;', '&lt;script&gt;')
        ->not->toContain('<img src=x', '<script>x()');
})->with(['steps', 'cards']);

it('asks for two to eight steps, each with a title', function (array $items, array $failing): void {
    $errors = Validator::make(['items' => $items], app(SectionRegistry::class)->find('process')->rules())->errors();

    expect(array_keys($errors->toArray()))->toBe($failing);
})->with([
    'two steps' => [processSteps(2), []],
    'eight steps' => [processSteps(8), []],
    'one step' => [processSteps(1), ['items']],
    'nine steps' => [processSteps(9), ['items']],
    'none' => [[], ['items']],
    'a step without a title' => [[...processSteps(2), ['icon' => 'bolt', 'title' => '', 'text' => 'Text']], ['items.2.title']],
    'an icon outside the set' => [[...processSteps(1), ['icon' => 'rocket', 'title' => 'Launch', 'text' => '']], ['items.1.icon']],
]);
