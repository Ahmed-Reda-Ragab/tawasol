<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\ProjectCard;
use App\Modules\Profile\Models\Project;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Support\Facades\Storage;

/*
 * Case studies, categories and featured projects (S28), from the profile to the Projects section.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = enterWorkspace();
});

function renderProjects(string $variant, Locale $locale = Locale::English): string
{
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'projects',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => app(SectionRegistry::class)->find('projects')->defaults($locale, 'designer')],
        'binding' => ['source' => 'profile.projects', 'ids' => null, 'limit' => 6],
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render('modern', $section, new SiteContext($locale, null, false))?->toHtml();
}

it('shows a project\'s story in the page language', function (string $variant): void {
    Project::factory()->caseStudy()->create();

    expect(renderProjects($variant))
        ->toContain('Read the case study', 'Food and drink', 'A new café nobody knew', 'A warm identity', 'Visitors started taking photos', '>Illustrator</li>', '>Photoshop</li>', 'Branding')
        ->and(renderProjects($variant, Locale::Arabic))
        ->toContain('اقرأ دراسة الحالة', 'مقهى جديد لا يعرفه أحد', '>إليستريتور</li>', '>فوتوشوب</li>');
})->with(['grid', 'list']);

it('keeps a project without a story as it was', function (string $variant): void {
    Project::factory()->create();

    expect(renderProjects($variant))->toContain('Specialty café identity')
        ->not->toContain('<details', 'Featured project', 'siteCategoryFilter');
})->with(['grid', 'list']);

it('escapes what the owner writes in a story', function (): void {
    Project::factory()->caseStudy()->create(['problem' => ['en' => '<script>alert(1)</script>'], 'tools' => ['en' => '<b>x</b>']]);

    expect(renderProjects('grid'))->toContain('&lt;script&gt;', '&lt;b&gt;x&lt;/b&gt;')->not->toContain('<script>alert', '<b>x</b>');
});

it('puts featured projects first, even within the limit', function (): void {
    Project::factory()->create(['title' => ['en' => 'First'], 'sort_order' => 1]);
    Project::factory()->create(['title' => ['en' => 'Second'], 'sort_order' => 2]);
    Project::factory()->featured()->create(['title' => ['en' => 'Star'], 'sort_order' => 3]);

    $titles = array_map(fn (ProjectCard $project): string => $project->title, app(ProfileCollections::class)->projects(Locale::English, null, 2));

    expect($titles)->toBe(['Star', 'First'])
        ->and(renderProjects('grid'))->toContain('Featured project');
});

it('filters by category only when there are two or more', function (string $variant): void {
    Project::factory()->create(['category' => ['en' => 'Branding'], 'sort_order' => 1]);
    Project::factory()->create(['category' => ['en' => 'Branding'], 'sort_order' => 2]);

    expect(renderProjects($variant))->not->toContain('siteCategoryFilter');

    Project::factory()->create(['category' => ['en' => 'Packaging'], 'sort_order' => 3]);
    $html = renderProjects($variant);

    expect($html)->toContain('siteCategoryFilter')
        ->and(substr_count($html, '<button type="button" data-category="Branding"'))->toBe(1)
        ->and(substr_count($html, '<li data-category="Branding"'))->toBe(2);
})->with(['grid', 'list']);

it('saves a story from the project form, and clears it again', function (): void {
    $this->actingAs($this->workspace->owner);
    $form = [
        'title' => ['ar' => 'هوية مقهى', 'en' => 'Café identity'],
        'category' => ['ar' => 'هوية', 'en' => 'Branding'],
        'problem' => ['ar' => 'لا أحد يعرفه', 'en' => 'Nobody knew it'],
        'tools' => ['ar' => 'فوتوشوب، إليستريتور', 'en' => ''],
        'is_featured' => '1',
    ];

    $this->post(route('profile.projects.store'), $form)->assertSessionHasNoErrors();
    $project = Project::query()->sole();

    expect($project->is_featured)->toBeTrue()
        ->and($project->getTranslations('problem'))->toBe(['ar' => 'لا أحد يعرفه', 'en' => 'Nobody knew it'])
        ->and($project->getTranslations('tools'))->toBe(['ar' => 'فوتوشوب، إليستريتور']);

    $this->get(route('profile.projects.edit', $project))->assertOk()->assertSee('Nobody knew it');

    $this->put(route('profile.projects.update', $project), [...$form, 'problem' => ['ar' => '', 'en' => ''], 'is_featured' => '0'])->assertSessionHasNoErrors();

    expect($project->refresh()->is_featured)->toBeFalse()->and($project->getTranslations('problem'))->toBe([]);
});

it('refuses a story that is too long', function (string $field, int $limit): void {
    $this->actingAs($this->workspace->owner)
        ->post(route('profile.projects.store'), ['title' => ['ar' => 'هوية', 'en' => 'Identity'], $field => ['ar' => str_repeat('x', $limit + 1)]])
        ->assertSessionHasErrors("{$field}.ar");
})->with([['category', 40], ['tools', 200], ['problem', 1000], ['result', 1000]]);
