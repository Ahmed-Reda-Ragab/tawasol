<?php

declare(strict_types=1);

use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

it('names the workspace\'s websites by id, deleted ones included', function (): void {
    enterWorkspace();
    $portfolio = Website::factory()->create(['name' => 'Portfolio']);
    $clinic = Website::factory()->create(['name' => 'Clinic']);
    $clinic->delete();
    Website::factory()->create(['name' => 'Not asked for']);

    $names = app(WebsiteDirectory::class)->names([$portfolio->id, $clinic->id, $portfolio->id, '01J00000000000000000000000']);

    expect($names)->toEqualCanonicalizing([$portfolio->id => 'Portfolio', $clinic->id => 'Clinic']);
});

it('never names another workspace\'s website or section', function (): void {
    [$website, $section] = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), function (): array {
        $website = Website::factory()->create(['name' => 'Someone else\'s']);

        return [$website, PageSection::factory()->for(WebsitePage::factory()->for($website), 'page')->create()];
    });
    enterWorkspace();

    expect(app(WebsiteDirectory::class)->names([$website->id]))->toBe([])
        ->and(app(WebsiteDirectory::class)->sectionName($section->id))->toBeNull();
});

it('names a section as the editor does, with its title in the website language', function (): void {
    enterWorkspace();
    app()->setLocale('en');
    $website = Website::factory()->inLanguage('ar')->create();
    $section = PageSection::factory()->for(WebsitePage::factory()->for($website), 'page')->create([
        'type' => 'contact',
        'content' => ['ar' => ['title' => 'راسلنا']],
    ]);

    expect(app(WebsiteDirectory::class)->sectionName($section->id))->toBe(__('editor.section_name', ['type' => __('sections.types.contact'), 'title' => 'راسلنا']))
        ->and(app(WebsiteDirectory::class)->sectionName('01J00000000000000000000000'))->toBeNull()
        ->and(app(WebsiteDirectory::class)->names([]))->toBe([]);
});
