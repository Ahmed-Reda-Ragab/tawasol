<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\ExperienceCard;
use App\Modules\Profile\DTOs\ProfileItemChoice;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The ProfileCollections contract (P2-02): what websites read from the profile's lists.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = enterWorkspace();
});

function profileCollectionsReader(): ProfileCollections
{
    return app(ProfileCollections::class);
}

it('reads roles in the owner\'s order, with the months written out in the page language', function (Locale $locale, array $expected): void {
    Experience::factory()->ended(2020, 12)->create(['start_year' => 2018, 'start_month' => 1, 'sort_order' => 2]);
    Experience::factory()->create(['sort_order' => 1]);

    $cards = profileCollectionsReader()->experience($locale);

    expect(array_map(fn (ExperienceCard $card): array => [$card->role, $card->start, $card->end, $card->isCurrent], $cards))->toBe($expected)
        ->and($cards[0]->startDate())->toBe('2021-03')
        ->and($cards[0]->endDate())->toBeNull()
        ->and($cards[1]->endDate())->toBe('2020-12');
})->with([
    'Arabic' => [Locale::Arabic, [['مصممة هويات أولى', 'مارس 2021', null, true], ['مصممة هويات أولى', 'يناير 2018', 'ديسمبر 2020', false]]],
    'English' => [Locale::English, [['Senior brand designer', 'March 2021', null, true], ['Senior brand designer', 'January 2018', 'December 2020', false]]],
]);

it('leaves out items not named in the page language, and other texts it lacks', function (): void {
    Experience::factory()->onlyIn('ar')->create();
    Experience::factory()->create(['organization' => ['ar' => 'استوديو النيل'], 'location' => null]);

    $cards = profileCollectionsReader()->experience(Locale::English);

    expect($cards)->toHaveCount(1)
        ->and($cards[0]->role)->toBe('Senior brand designer')
        ->and($cards[0]->organization)->toBeNull()
        ->and($cards[0]->location)->toBeNull()
        ->and($cards[0]->description)->toBe('I lead the design team on identity projects.');
});

it('reads only the picked items, still in the owner\'s order, and at most the limit', function (?array $pick, ?int $limit, array $expected): void {
    $names = ['First', 'Second', 'Third', 'Fourth'];
    $ids = [];

    foreach ($names as $position => $name) {
        $ids[$name] = Skill::factory()->create(['name' => ['en' => $name], 'sort_order' => $position + 1])->id;
    }

    $picked = $pick === null ? null : array_map(fn (string $name): string => $ids[$name], $pick);

    expect(array_column(profileCollectionsReader()->skills(Locale::English, $picked, $limit), 'name'))->toBe($expected);
})->with([
    'everything' => [null, null, ['First', 'Second', 'Third', 'Fourth']],
    'a limit' => [null, 2, ['First', 'Second']],
    'picked, in the owner\'s order' => [['Fourth', 'Second'], null, ['Second', 'Fourth']],
    'picked and limited' => [['Fourth', 'Third', 'First'], 2, ['First', 'Third']],
    'nothing picked' => [[], null, []],
    'an id that is gone' => [['Second'], 5, ['Second']],
]);

it('reads education, skills and certifications with their details', function (): void {
    Education::factory()->create(['start_year' => null, 'end_year' => 2016, 'field' => ['ar' => 'التصميم الجرافيكي']]);
    Skill::factory()->create(['level' => null, 'group' => ['en' => 'Design tools']]);
    Certification::factory()->expiring(2027, 5)->create();

    $degree = profileCollectionsReader()->education(Locale::English)[0];
    $skill = profileCollectionsReader()->skills(Locale::English)[0];
    $certificate = profileCollectionsReader()->certifications(Locale::Arabic)[0];

    expect([$degree->degree, $degree->institution, $degree->field, $degree->startYear, $degree->endYear])->toBe(['Bachelor of Fine Arts', 'Helwan University', null, null, 2016])
        ->and([$skill->name, $skill->level, $skill->group, $skill->maxLevel])->toBe(['Logo design', null, 'Design tools', 5])
        ->and([$certificate->name, $certificate->issuer, $certificate->issued, $certificate->issuedDate, $certificate->expires, $certificate->expiryDate, $certificate->credentialUrl])
        ->toBe(['شهادة تصميم تجربة المستخدم', 'جوجل', 'مايو 2022', '2022-05', 'مايو 2027', '2027-05', 'https://example.com/credential/123']);
});

it('reads a project\'s cover and images as public webp conversions with their sizes', function (): void {
    $project = Project::factory()->create();
    $cover = $project->addMedia(UploadedFile::fake()->image('cover.jpg', 2000, 1500))->withCustomProperties(['width' => 2000, 'height' => 1500])->toMediaCollection(Project::COVER);
    $project->addMedia(UploadedFile::fake()->image('a.jpg', 400, 300))->withCustomProperties(['width' => 400, 'height' => 300])->toMediaCollection(Project::IMAGES);
    $project->addMedia(UploadedFile::fake()->image('no-size.jpg', 400, 300))->toMediaCollection(Project::IMAGES);
    Project::factory()->create(['title' => ['en' => 'Without images'], 'sort_order' => 2]);

    [$card, $bare] = profileCollectionsReader()->projects(Locale::English);
    $base = Storage::disk('public')->url('workspaces/'.$this->workspace->id."/{$cover->uuid}/conversions/file-");

    expect($card->cover?->src)->toBe($base.'md.webp')
        ->and($card->cover?->srcset)->toBe("{$base}thumb.webp 320w, {$base}md.webp 960w, {$base}lg.webp 1600w")
        ->and([$card->cover?->width, $card->cover?->height])->toBe([960, 720])
        ->and($card->cover?->full)->toBe($base.'lg.webp')
        ->and($card->images)->toHaveCount(1)
        ->and([$card->images[0]->width, $card->images[0]->height])->toBe([400, 300])
        ->and($card->mainImage())->toBe($card->cover)
        ->and([$card->title, $card->summary, $card->role, $card->link, $card->year])->toBe(['Specialty café identity', 'Logo, colours and packaging for a new café.', 'Lead designer', 'https://example.com/cafe', 2024])
        ->and($bare->cover)->toBeNull()
        ->and($bare->images)->toBe([])
        ->and($bare->mainImage())->toBeNull();
});

it('offers every item of a list as a choice, named in the given language or else in another one', function (): void {
    Experience::factory()->onlyIn('ar')->create(['sort_order' => 2]);
    $first = Experience::factory()->create(['role' => ['en' => 'Designer'], 'sort_order' => 1]);

    $choices = profileCollectionsReader()->choices(ProfileCollections::EXPERIENCE, Locale::English);

    expect(array_map(fn (ProfileItemChoice $choice): string => $choice->label, $choices))->toBe(['Designer', 'مصممة هويات أولى'])
        ->and($choices[0]->id)->toBe($first->id)
        ->and(profileCollectionsReader()->choices('hobbies', Locale::English))->toBe([]);
});

it('never reads another workspace\'s items', function (): void {
    $other = Workspace::factory()->create();
    enterWorkspace($other);
    $foreign = Skill::factory()->create(['name' => ['en' => 'Foreign']]);
    enterWorkspace($this->workspace);
    Skill::factory()->create(['name' => ['en' => 'Own']]);

    expect(array_column(profileCollectionsReader()->skills(Locale::English), 'name'))->toBe(['Own'])
        ->and(profileCollectionsReader()->skills(Locale::English, [$foreign->id]))->toBe([])
        ->and(array_column(profileCollectionsReader()->choices(ProfileCollections::SKILLS, Locale::English), 'label'))->toBe(['Own']);
});
