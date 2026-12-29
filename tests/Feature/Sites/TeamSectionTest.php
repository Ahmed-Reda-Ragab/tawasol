<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/*
 * The team section (P2-19): members with a photo from the website library, a name, a role,
 * a short bio and a link, as a grid of cards or a list.
 */

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders a team section in one layout, starting from its defaults.
 *
 * @param  array<string, mixed>  $content
 */
function teamHtml(array $content = [], string $variant = 'grid', Locale $locale = Locale::English, string $theme = 'without-views', bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('team');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'team',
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
 * One member with only the given parts filled.
 *
 * @param  array<string, mixed>  $parts
 * @return array<string, mixed>
 */
function teamMember(array $parts): array
{
    return [...['photo' => null, 'name' => 'Nour Hassan', 'role' => '', 'bio' => '', 'link' => null], ...$parts];
}

it('shows each member\'s name, role and bio in the page language', function (string $variant, Locale $locale, array $words, string $theme): void {
    expect(teamHtml(variant: $variant, locale: $locale, theme: $theme))->toContain(...$words);
})->with(['grid', 'list'])->with([
    'Arabic' => [Locale::Arabic, ['مريم عادل', 'المديرة الإبداعية', 'تقود كل مشروع', 'هنا فؤاد']],
    'English' => [Locale::English, ['Mariam Adel', 'Creative director', 'Leads every project', 'Hana Fouad']],
])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('opens a member\'s website in a new tab and says so, and keeps a page link in place', function (string $variant): void {
    $html = teamHtml(['items' => [
        teamMember(['name' => 'Outside', 'link' => 'https://linkedin.com/in/nour']),
        teamMember(['name' => 'Inside', 'link' => '#contact']),
    ]], $variant);

    expect($html)->toContain('href="https://linkedin.com/in/nour"', 'target="_blank" rel="noopener"', '(opens in a new tab)', 'href="#contact"')
        ->and(substr_count($html, 'target="_blank"'))->toBe(1);
})->with(['grid', 'list']);

it('never links a name to an address refused by the rules', function (string $variant): void {
    expect(teamHtml(['items' => [teamMember(['name' => 'Nour', 'link' => 'javascript:alert(1)'])]], $variant))
        ->toContain('Nour')->not->toContain('javascript:', '<a ');
})->with(['grid', 'list']);

it('shows the photo from the library beside the name, or the first letter of the name', function (string $variant): void {
    Storage::fake('local');
    Storage::fake('public');
    $photo = (string) app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('nour.jpg', 600, 600))->uuid;

    expect(teamHtml(['items' => [teamMember(['photo' => $photo])]], $variant))->toContain('srcset=', 'alt=""', 'loading="lazy"')
        ->and(teamHtml(['items' => [teamMember(['name' => 'nour hassan'])]], $variant))->toMatch('#<span aria-hidden="true"[^>]*>N</span>#')->not->toContain('<img');
})->with(['grid', 'list']);

it('leaves out a member without a name, and is left out without members except in the preview', function (string $variant): void {
    expect(teamHtml(['items' => [teamMember(['name' => '', 'role' => 'Ghost role'])]], $variant))->toBe('')
        ->and(teamHtml(['items' => []], $variant, preview: true))->toContain('Add items in the editor');
})->with(['grid', 'list']);

it('escapes the owner\'s words', function (string $variant): void {
    expect(teamHtml(['items' => [teamMember(['name' => '<b>Nour</b>', 'bio' => '<script>x()</script>'])]], $variant))
        ->toContain('&lt;b&gt;Nour&lt;/b&gt;', '&lt;script&gt;')
        ->not->toContain('<b>Nour', '<script>x()');
})->with(['grid', 'list']);

it('asks for a name for each member, at most twelve, and a safe link', function (array $items, array $failing): void {
    $errors = Validator::make(['items' => $items], app(SectionRegistry::class)->find('team')->rules())->errors();

    expect(array_keys($errors->toArray()))->toBe($failing);
})->with([
    'one member' => [[teamMember([])], []],
    'none' => [[], []],
    'twelve members' => [array_fill(0, 12, teamMember([])), []],
    'thirteen members' => [array_fill(0, 13, teamMember([])), ['items']],
    'a member without a name' => [[teamMember(['name' => ''])], ['items.0.name']],
    'a javascript link' => [[teamMember(['link' => 'javascript:alert(1)'])], ['items.0.link']],
    'a photo that is not an image id' => [[teamMember(['photo' => 'photo.jpg'])], ['items.0.photo']],
]);
