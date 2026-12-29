<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Modules\Content\Services\LegalPages;
use App\Modules\Content\Services\MarkdownPages;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Services\WorkspaceExports;

it('shows every legal page in Arabic and English, right to left in Arabic', function (string $document, string $locale, string $dir): void {
    $page = app(LegalPages::class)->find($document, Locale::from($locale));

    expect($page)->not->toBeNull();

    $this->withSession([SetLocale::SESSION_KEY => $locale])
        ->get(route('legal.show', $document))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSeeText($page->title)
        ->assertDontSee('{company_name}')
        ->assertDontSee('{subprocessors}');
})->with(['terms', 'privacy', 'acceptable-use', 'data-processing'])->with([
    'Arabic' => ['ar', 'rtl'],
    'English' => ['en', 'ltr'],
]);

it('says the pages are drafts until the lawyer reviewed them', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('legal.show', 'terms'))
        ->assertOk()
        ->assertSee('data-legal-draft', false)
        ->assertSeeText(__('legal.draft.title', [], 'en'));

    config(['legal.reviewed' => true]);

    $this->get(route('legal.show', 'terms'))->assertOk()->assertDontSee('data-legal-draft', false);
});

it('fills the company details, contact and sub-processors from the config and highlights placeholders', function (): void {
    config([
        'legal.company.name' => ['ar' => 'شركة تواصل', 'en' => 'Tawasol LLC'],
        'legal.contact_email' => 'privacy@tawasol.test',
        'legal.subprocessors' => [['name' => 'Hosting Co', 'purpose' => ['ar' => 'الاستضافة', 'en' => 'Hosting'], 'location' => 'Germany']],
    ]);

    $response = $this->withSession([SetLocale::SESSION_KEY => 'en'])->get(route('legal.show', 'privacy'))->assertOk();

    $response->assertSeeText('Tawasol LLC')
        ->assertSeeText('privacy@tawasol.test')
        ->assertSee('<strong>Hosting Co</strong> — Hosting (Germany)', false)
        ->assertSee('<mark data-placeholder dir="auto">', false);
});

it('answers 404 for a legal page that does not exist', function (): void {
    $this->get('/legal/cookies')->assertNotFound();
});

it('opens a legal page in the language of the link', function (): void {
    $this->get(route('legal.show', ['document' => 'privacy', 'lang' => 'en']))
        ->assertRedirect(route('legal.show', 'privacy'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');
});

it('strips raw HTML and unsafe links from the Markdown', function (): void {
    $root = storage_path('framework/testing/content-'.uniqid());
    mkdir($root.'/legal/en', 0777, true);
    file_put_contents($root.'/legal/en/terms.md', "---\ntitle: T: with colon\nsummary: S\n---\n<script>alert(1)</script>\n\n[click](javascript:alert(1)) and {company_name}\n");

    $page = (new MarkdownPages($root))->find('legal', 'terms', Locale::English, ['company_name' => '[[Name]]']);

    expect($page->title)->toBe('T: with colon')
        ->and($page->html)->not->toContain('<script>')
        ->and($page->html)->not->toContain('javascript:')
        ->and($page->html)->toContain('<mark data-placeholder dir="auto">Name</mark>');

    array_map(unlink(...), glob($root.'/legal/en/*') ?: []);
    rmdir($root.'/legal/en');
    rmdir($root.'/legal');
    rmdir($root);
});

it('states the export link lifetime the exports really use', function (): void {
    expect(LegalPages::EXPORT_LINK_HOURS)->toBe(WorkspaceExports::LINK_HOURS);
});

it('links the legal pages from the home page, the auth pages and the dashboard', function (): void {
    $links = fn ($response) => collect(LegalPages::DOCUMENTS)->each(fn (string $document) => $response->assertSee('href="'.route('legal.show', $document).'"', false));

    $links($this->get(route('home'))->assertOk());
    $links($this->get(route('login'))->assertOk());
    $links($this->get(route('register'))->assertOk());

    $workspace = Workspace::factory()->create();
    $links($this->actingAs($workspace->owner)->get(route('dashboard'))->assertOk());
});
