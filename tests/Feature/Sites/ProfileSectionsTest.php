<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Actions\SaveExperience;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Themes\Themes;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The profile-bound sections (P2-04, P2-06): experience, education, skills, projects and
 * certifications, read live from the profile's lists. Every behaviour holds in every theme;
 * "shared views" is a theme key with no views of its own, so the shared views are used.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = enterWorkspace();
});

/**
 * Renders one profile section with a theme, from its defaults and default binding unless
 * given, while the dashboard is in the other language, so a word in the wrong language shows up.
 *
 * @param  array<string, mixed>|null  $binding
 */
function renderProfileSection(string $theme, string $type, string $variant, Locale $locale, ?array $binding = null, bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $sectionType = app(SectionRegistry::class)->find($type);
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => $type,
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => (array) $sectionType?->defaults($locale, 'freelancer')],
        'binding' => $binding ?? $sectionType?->defaultBinding(),
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview))?->toHtml();
}

/**
 * One item in each profile list, written in both languages.
 */
function fillProfileLists(): void
{
    Experience::factory()->create(['sort_order' => 1]);
    Education::factory()->create(['sort_order' => 1]);
    Skill::factory()->create(['group' => ['ar' => 'الهوية البصرية', 'en' => 'Brand identity'], 'sort_order' => 1]);
    Project::factory()->create(['sort_order' => 1]);
    Certification::factory()->expiring(2025, 5)->create(['sort_order' => 1]);
}

/**
 * What a section shows for the items of fillProfileLists in one language; the second
 * entry is the item's name.
 *
 * @return list<string>
 */
function profileSectionWords(string $type, Locale $locale): array
{
    return [
        'experience' => [
            'ar' => ['الخبرات العملية', 'مصممة هويات أولى', 'استوديو النيل · القاهرة', 'أقود فريق التصميم', '<time datetime="2021-03"><bdi>مارس 2021</bdi></time>', 'حتى الآن'],
            'en' => ['Experience', 'Senior brand designer', 'Nile Studio · Cairo', 'I lead the design team', '<time datetime="2021-03"><bdi>March 2021</bdi></time>', 'Present'],
        ],
        'education' => [
            'ar' => ['المؤهلات العلمية', 'بكالوريوس الفنون الجميلة', 'جامعة حلوان · التصميم الجرافيكي', '<time datetime="2012"><bdi>2012</bdi></time>', '<time datetime="2016"><bdi>2016</bdi></time>'],
            'en' => ['Education', 'Bachelor of Fine Arts', 'Helwan University · Graphic design', '<time datetime="2012"><bdi>2012</bdi></time>', '<time datetime="2016"><bdi>2016</bdi></time>'],
        ],
        'skills' => [
            'ar' => ['المهارات', 'تصميم الشعارات', 'الهوية البصرية'],
            'en' => ['Skills', 'Logo design', 'Brand identity'],
        ],
        'projects' => [
            'ar' => ['مشروعات مختارة', 'هوية مقهى مختص', 'شعار وألوان وتغليف لمقهى جديد.', 'المصممة الرئيسية', '<time datetime="2024"><bdi>2024</bdi></time>', 'عرض المشروع'],
            'en' => ['Selected projects', 'Specialty café identity', 'Logo, colours and packaging for a new café.', 'Lead designer', '<time datetime="2024"><bdi>2024</bdi></time>', 'View project'],
        ],
        'certifications' => [
            'ar' => ['الشهادات المهنية', 'شهادة تصميم تجربة المستخدم', 'جوجل', 'صدرت في <time datetime="2022-05"><bdi>مايو 2022</bdi></time>', 'تنتهي في <time datetime="2025-05"><bdi>مايو 2025</bdi></time>', 'عرض الشهادة'],
            'en' => ['Certifications', 'UX Design Certificate', 'Google', 'Issued <time datetime="2022-05"><bdi>May 2022</bdi></time>', 'Expires <time datetime="2025-05"><bdi>May 2025</bdi></time>', 'Show credential'],
        ],
    ][$type][$locale->value];
}

dataset('profile section themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

dataset('profile section layouts', [
    'experience timeline' => ['experience', 'timeline'],
    'experience list' => ['experience', 'list'],
    'education timeline' => ['education', 'timeline'],
    'education list' => ['education', 'list'],
    'skills chips' => ['skills', 'chips'],
    'skills bars' => ['skills', 'bars'],
    'projects grid' => ['projects', 'grid'],
    'projects list' => ['projects', 'list'],
    'certifications list' => ['certifications', 'list'],
    'certifications cards' => ['certifications', 'cards'],
]);

it('shows the live profile list in the page language, in every layout and theme', function (string $type, string $variant, Locale $locale, string $theme): void {
    fillProfileLists();
    $other = $locale === Locale::Arabic ? Locale::English : Locale::Arabic;

    expect(renderProfileSection($theme, $type, $variant, $locale))
        ->toMatch('/^\s*<section id="'.$type.'" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/')
        ->toContain(...profileSectionWords($type, $locale))
        ->not->toContain(profileSectionWords($type, $other)[1]);
})->with('profile section layouts')->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
])->with('profile section themes');

it('is left out of public pages without items and says where to add them in the preview', function (string $type, string $variant, string $theme): void {
    expect(renderProfileSection($theme, $type, $variant, Locale::English))->toBe('')
        ->and(renderProfileSection($theme, $type, $variant, Locale::English, preview: true))
        ->toContain('in your Profile, in the language of this page, to show')
        ->and(renderProfileSection($theme, $type, $variant, Locale::Arabic, preview: true))
        ->toContain('بلغة هذه الصفحة من «الملف المهني»');
})->with('profile section layouts')->with('profile section themes');

it('leaves out the items that are not written in the page language', function (): void {
    Experience::factory()->onlyIn('en')->create(['role' => ['en' => 'Art director'], 'sort_order' => 1]);
    Experience::factory()->create(['sort_order' => 2]);

    expect(renderProfileSection('without-views', 'experience', 'timeline', Locale::Arabic))->toContain('مصممة هويات أولى')->not->toContain('Art director')
        ->and(renderProfileSection('without-views', 'experience', 'timeline', Locale::English))->toContain('Art director', 'Senior brand designer');

    Experience::query()->where('sort_order', 2)->delete();

    expect(renderProfileSection('without-views', 'experience', 'list', Locale::Arabic))->toBe('');
});

it('shows only the chosen items, in the owner\'s order, and no more than the limit', function (?array $ids, int $limit, array $shown, array $hidden): void {
    $roles = [];

    foreach (['Designer', 'Art director', 'Illustrator'] as $position => $role) {
        $roles[$role] = Experience::factory()->onlyIn('en')->create(['role' => ['en' => $role], 'sort_order' => $position + 1])->id;
    }

    $binding = ['source' => 'profile.experience', 'ids' => $ids === null ? null : array_map(fn (string $role): string => $roles[$role], $ids), 'limit' => $limit];
    $html = renderProfileSection('without-views', 'experience', 'list', Locale::English, $binding);

    expect($html)->toContain(...$shown)
        ->and(array_filter($hidden, fn (string $role): bool => str_contains($html, $role)))->toBe([])
        ->and(array_map(fn (string $role): int|false => strpos($html, $role), $shown))->toBe(collect($shown)->map(fn (string $role): int|false => strpos($html, $role))->sort()->values()->all());
})->with([
    'every item' => [null, 6, ['Designer', 'Art director', 'Illustrator'], []],
    'the first two' => [null, 2, ['Designer', 'Art director'], ['Illustrator']],
    'chosen, in the owner\'s order' => [['Illustrator', 'Designer'], 6, ['Designer', 'Illustrator'], ['Art director']],
    'chosen and limited' => [['Illustrator', 'Art director'], 1, ['Art director'], ['Designer', 'Illustrator']],
]);

it('falls back to the default limit when the stored binding is malformed', function (): void {
    foreach (range(1, 8) as $position) {
        Experience::factory()->onlyIn('en')->create(['role' => ['en' => "Role {$position}"], 'sort_order' => $position]);
    }

    $html = renderProfileSection('without-views', 'experience', 'list', Locale::English, ['ids' => 'all', 'limit' => 500]);

    expect($html)->toContain('Role 1', 'Role 6')->not->toContain('Role 7');
});

it('ends a past job with its last month and a running one with “Present”', function (): void {
    Experience::factory()->ended(2020, 12)->create(['start_year' => 2018, 'start_month' => 1, 'sort_order' => 1]);

    expect(renderProfileSection('without-views', 'experience', 'timeline', Locale::Arabic))
        ->toContain('<time datetime="2018-01"><bdi>يناير 2018</bdi></time>', '<time datetime="2020-12"><bdi>ديسمبر 2020</bdi></time>')
        ->not->toContain('حتى الآن');
});

it('groups skills under their group names after the skills without one', function (string $variant): void {
    Skill::factory()->create(['name' => ['en' => 'Typography'], 'group' => ['en' => 'Design'], 'sort_order' => 1]);
    Skill::factory()->create(['name' => ['en' => 'Copywriting'], 'group' => null, 'sort_order' => 2]);
    Skill::factory()->create(['name' => ['en' => 'Figma'], 'group' => ['en' => 'Tools'], 'sort_order' => 3]);
    Skill::factory()->create(['name' => ['en' => 'Layout'], 'group' => ['en' => 'Design'], 'sort_order' => 4]);

    $html = renderProfileSection('without-views', 'skills', $variant, Locale::English);
    $positions = array_map(fn (string $word): int|false => strpos($html, $word), ['Copywriting', '>Design<', 'Typography', 'Layout', '>Tools<', 'Figma']);

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());
})->with(['chips', 'bars']);

it('shows each skill level as five steps named for screen readers, and no bar without a level', function (Locale $locale, string $label): void {
    Skill::factory()->create(['sort_order' => 1]);
    Skill::factory()->create(['name' => ['ar' => 'الرسم', 'en' => 'Drawing'], 'level' => null, 'sort_order' => 2]);

    $html = renderProfileSection('without-views', 'skills', 'bars', $locale);

    expect($html)->toContain('role="img" aria-label="'.$label.'"', '<bdi>4/5</bdi>')
        ->and(substr_count($html, 'role="img"'))->toBe(1)
        ->and(substr_count($html, 'h-2 flex-1 rounded-full bg-primary'))->toBe(4)
        ->and(substr_count($html, 'h-2 flex-1 rounded-full bg-line'))->toBe(1);
})->with([
    'Arabic' => [Locale::Arabic, 'المستوى 4 من 5'],
    'English' => [Locale::English, 'Level 4 of 5'],
]);

it('shows a project\'s cover from the profile media in the grid, and every image in a lightbox in the list', function (): void {
    $project = Project::factory()->create(['sort_order' => 1]);
    $cover = $project->addMedia(UploadedFile::fake()->image('cover.jpg', 1200, 900))->withCustomProperties(['width' => 1200, 'height' => 900])->toMediaCollection(Project::COVER);
    $photo = $project->addMedia(UploadedFile::fake()->image('photo.jpg', 400, 300))->withCustomProperties(['width' => 400, 'height' => 300])->toMediaCollection(Project::IMAGES);
    $url = fn (string $uuid, string $size): string => Storage::disk('public')->url('workspaces/'.$this->workspace->id."/{$uuid}/conversions/file-{$size}.webp");

    expect(renderProfileSection('without-views', 'projects', 'grid', Locale::English))
        ->toContain('<img src="'.$url($cover->uuid, 'md').'" srcset="'.$url($cover->uuid, 'thumb').' 320w, '.$url($cover->uuid, 'md').' 960w, '.$url($cover->uuid, 'lg').' 1200w"', 'width="960" height="720"', 'alt=""')
        ->not->toContain($photo->uuid);

    expect(renderProfileSection('without-views', 'projects', 'list', Locale::English))
        ->toContain(
            'x-data="siteLightbox" data-lightbox',
            '<a href="'.$url($cover->uuid, 'lg').'" data-lightbox-item data-caption="Specialty café identity"',
            'alt="Specialty café identity, image 1"',
            '<a href="'.$url($photo->uuid, 'lg').'" data-lightbox-item',
            'alt="Specialty café identity, image 2"',
        );
});

it('prints a project without images as text, and no lightbox for it', function (): void {
    Project::factory()->create(['sort_order' => 1]);

    expect(renderProfileSection('without-views', 'projects', 'list', Locale::English))->toContain('Specialty café identity')->not->toContain('<img', 'data-lightbox')
        ->and(renderProfileSection('without-views', 'projects', 'grid', Locale::English))->not->toContain('<img');
});

it('opens project and credential links in a new tab, and prints only web addresses', function (string $type, string $variant, string $column): void {
    $model = $type === 'projects' ? Project::class : Certification::class;
    $model::factory()->create(['sort_order' => 1]);
    $model::factory()->create([$column => 'javascript:alert(1)', 'sort_order' => 2]);

    $html = renderProfileSection('without-views', $type, $variant, Locale::English);

    expect($html)->toContain('href="'.($type === 'projects' ? 'https://example.com/cafe' : 'https://example.com/credential/123').'"', 'target="_blank"', 'rel="noopener"', '(opens in a new tab)')
        ->not->toContain('javascript:')
        ->and(substr_count($html, 'target="_blank"'))->toBe(1);
})->with([
    'project' => ['projects', 'grid', 'link'],
    'credential' => ['certifications', 'cards', 'credential_url'],
]);

it('escapes what the owner wrote', function (): void {
    Experience::factory()->onlyIn('en')->create(['role' => ['en' => '<script>alert(1)</script>'], 'description' => ['en' => '<b>bold</b>'], 'sort_order' => 1]);

    expect(renderProfileSection('without-views', 'experience', 'timeline', Locale::English))
        ->not->toContain('<script>alert(1)</script>', '<b>bold</b>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;', '&lt;b&gt;bold&lt;/b&gt;');
});

describe('on the published website', function (): void {
    beforeEach(function (): void {
        app(CurrentWorkspace::class)->forget();
        $this->owned = Workspace::factory()->create(['default_locale' => 'ar']);
    });

    it('shows the profile lists live, and again after a change without publishing again', function (): void {
        $context = $this->owned->toContext();
        $experience = app(CurrentWorkspace::class)->runAs($context, function (): Experience {
            ProfessionalProfile::factory()->create();
            $experience = Experience::factory()->create(['sort_order' => 1]);

            $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
            $website->update(['slug' => 'sara']);
            app(AddSection::class)->handle($website, app(SectionRegistry::class)->find('experience'), 'timeline');
            app(PublishWebsite::class)->handle($website, $this->owned->owner);

            return $experience;
        });

        $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))->assertOk()->assertSee('Senior brand designer')->assertSee('Present');
        $this->get(route('sites.page', ['site' => 'sara']))->assertOk()->assertSee('مصممة هويات أولى');

        app(CurrentWorkspace::class)->runAs($context, fn (): Experience => app(SaveExperience::class)->handle($experience, [
            'role' => ['ar' => 'مديرة إبداعية', 'en' => 'Creative director'],
            'organization' => ['en' => 'Nile Studio'],
            'start_month' => 3,
            'start_year' => 2021,
            'is_current' => true,
        ]));

        $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))->assertOk()->assertSee('Creative director')->assertDontSee('Senior brand designer');
        $this->get(route('sites.page', ['site' => 'sara']))->assertOk()->assertSee('مديرة إبداعية');
    });

    it('keeps the stored choice of items in the published copy', function (): void {
        $website = app(CurrentWorkspace::class)->runAs($this->owned->toContext(), function (): Website {
            ProfessionalProfile::factory()->create();
            Experience::factory()->onlyIn('en')->create(['role' => ['en' => 'Designer'], 'sort_order' => 1]);
            $chosen = Experience::factory()->onlyIn('en')->create(['role' => ['en' => 'Illustrator'], 'sort_order' => 2]);

            $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('en')->locales());
            $website->update(['slug' => 'sara']);
            $section = app(AddSection::class)->handle($website, app(SectionRegistry::class)->find('experience'), 'list');
            $section->update(['binding' => ['source' => 'profile.experience', 'ids' => [$chosen->id], 'limit' => 6]]);
            app(PublishWebsite::class)->handle($website, $this->owned->owner);

            return $website;
        });

        expect($website->slug)->toBe('sara');

        $this->get(route('sites.page', ['site' => 'sara']))->assertOk()->assertSee('Illustrator')->assertDontSee('>Designer<', false);
    });
});
