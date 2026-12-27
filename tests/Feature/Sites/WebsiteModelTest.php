<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\UniqueConstraintViolationException;

it('keeps every website address unique across all workspaces', function (): void {
    $first = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($first->toContext(), fn (): Website => Website::factory()->create(['slug' => 'sara']));

    enterWorkspace();
    Website::factory()->create(['slug' => 'sara']);
})->throws(UniqueConstraintViolationException::class);

it('lists its languages with the default first', function (): void {
    enterWorkspace();

    $website = Website::factory()->create(['default_locale' => 'en', 'locales' => ['ar', 'en']]);

    expect($website->languages())->toBe([Locale::English, Locale::Arabic]);
});

it('reads a section\'s content per language', function (): void {
    enterWorkspace();

    $section = PageSection::factory()->create(['content' => ['ar' => ['title' => 'أهلًا'], 'en' => ['title' => 'Hello']]]);

    expect($section->contentFor('en'))->toBe(['title' => 'Hello'])
        ->and($section->contentFor('fr'))->toBe([])
        ->and($section->page->website->workspace_id)->toBe($section->workspace_id);
});
