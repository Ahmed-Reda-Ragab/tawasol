<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Modules\Content\Services\HelpCenter;
use App\Modules\Content\Services\MarkdownPages;
use App\Modules\Workspace\Models\Workspace;

it('has every article in Arabic and English, with a known category and an order', function (): void {
    $pages = app(MarkdownPages::class);
    $arabic = $pages->slugs('help', Locale::Arabic);

    expect($arabic)->toHaveCount(15)
        ->and($pages->slugs('help', Locale::English))->toBe($arabic);

    foreach (Locale::cases() as $locale) {
        foreach ($pages->all('help', $locale) as $article) {
            expect($article->title)->not->toBe($article->slug)
                ->and($article->summary)->not->toBe('')
                ->and(HelpCenter::CATEGORIES)->toContain($article->meta('category'))
                ->and((int) $article->meta('order'))->toBeGreaterThan(0)
                ->and($article->html)->not->toContain('<script');
        }
    }
});

it('links only to articles that exist', function (): void {
    $pages = app(MarkdownPages::class);

    foreach (Locale::cases() as $locale) {
        $slugs = $pages->slugs('help', $locale);

        foreach ($pages->all('help', $locale) as $article) {
            preg_match_all('#href="/help/([a-z0-9-]+)"#', $article->html, $links);

            expect(array_diff($links[1], $slugs))->toBe([], "Broken link in {$locale->value}/{$article->slug}");
        }
    }
});

it('lists the articles by category in the visitor\'s language', function (string $locale, string $dir): void {
    $response = $this->withSession([SetLocale::SESSION_KEY => $locale])
        ->get(route('help.index'))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false);

    foreach (HelpCenter::CATEGORIES as $category) {
        $response->assertSee('data-help-category="'.$category.'"', false)->assertSeeText(__('help.categories.'.$category, [], $locale));
    }

    foreach (app(HelpCenter::class)->articles(Locale::from($locale)) as $article) {
        $response->assertSee('href="'.route('help.show', $article->slug).'"', false);
    }
})->with([
    'Arabic' => ['ar', 'rtl'],
    'English' => ['en', 'ltr'],
]);

it('shows one category', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('help.index', ['category' => 'account']))
        ->assertOk()
        ->assertSee('data-help-category="account"', false)
        ->assertDontSee('data-help-category="website"', false);
});

it('finds articles by their title or summary, in Arabic too', function (): void {
    $english = app(HelpCenter::class)->search('telegram', Locale::English);
    $arabic = app(HelpCenter::class)->search('تيليجرام', Locale::Arabic);

    expect(collect($english)->pluck('slug'))->toContain('alerts')
        ->and(collect($arabic)->pluck('slug'))->toContain('alerts');

    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('help.index', ['q' => 'Telegram']))
        ->assertOk()
        ->assertSee('data-help-results', false)
        ->assertSee('href="'.route('help.show', 'alerts').'"', false);

    $this->get(route('help.index', ['q' => 'zzzz-nothing']))
        ->assertOk()
        ->assertSeeText(__('help.search.empty', [], 'en'));
});

it('shows an article with the others of its category', function (): void {
    $article = app(HelpCenter::class)->find('publish-share', Locale::English);

    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('help.show', 'publish-share'))
        ->assertOk()
        ->assertSeeText($article->title)
        ->assertSee('data-help-article="publish-share"', false)
        ->assertSeeText(__('help.related', [], 'en'));
});

it('answers 404 for an article that does not exist', function (): void {
    $this->get(route('help.show', 'nothing-here'))->assertNotFound();
    $this->get('/help/..%2Fetc')->assertNotFound();
});

it('links dashboard pages to the help article about them', function (string $route, string $article): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route($route))
        ->assertOk()
        ->assertSee('data-help-link="'.$article.'"', false)
        ->assertSee('href="'.route('help.show', $article).'"', false);

    expect(app(HelpCenter::class)->find($article, Locale::Arabic))->not->toBeNull();
})->with([
    'dashboard' => ['dashboard', 'getting-started'],
    'profile' => ['profile.edit', 'profile'],
    'websites' => ['websites.index', 'create-website'],
    'leads' => ['leads.index', 'forms-leads'],
    'alerts' => ['settings.notifications', 'alerts'],
    'data' => ['settings.data', 'export-deletion'],
]);
