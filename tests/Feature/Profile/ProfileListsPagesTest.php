<?php

declare(strict_types=1);

use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/*
 * The profile's lists (P2-02): experience, education, skills, projects, certifications and
 * locations (P3-15).
 * Every list works the same way, so the shared behaviour runs once per list; each list's
 * own rules follow.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Runs the callback inside the test's workspace, for reading scoped records.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inProfileListWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A filled form for one list; $overrides replace its values.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function profileListForm(ProfileCollection $collection, array $overrides = []): array
{
    $form = match ($collection) {
        ProfileCollection::Experience => [
            'role' => ['ar' => 'مصممة هويات أولى', 'en' => 'Senior brand designer'],
            'organization' => ['ar' => 'استوديو النيل', 'en' => ''],
            'location' => ['ar' => null, 'en' => null],
            'description' => ['ar' => 'أقود فريق التصميم.', 'en' => null],
            'start_month' => '3',
            'start_year' => '2021',
            'is_current' => '0',
            'end_month' => '6',
            'end_year' => '2023',
        ],
        ProfileCollection::Education => [
            'degree' => ['ar' => 'بكالوريوس الفنون الجميلة', 'en' => 'Bachelor of Fine Arts'],
            'institution' => ['ar' => 'جامعة حلوان', 'en' => ''],
            'field' => ['ar' => null, 'en' => null],
            'description' => ['ar' => null, 'en' => null],
            'start_year' => '2012',
            'end_year' => '2016',
        ],
        ProfileCollection::Skills => [
            'name' => ['ar' => 'تصميم الشعارات', 'en' => 'Logo design'],
            'group' => ['ar' => 'التصميم', 'en' => ''],
            'level' => '4',
        ],
        ProfileCollection::Projects => [
            'title' => ['ar' => 'هوية مقهى مختص', 'en' => 'Specialty café identity'],
            'summary' => ['ar' => 'شعار وألوان وتغليف.', 'en' => ''],
            'role' => ['ar' => null, 'en' => null],
            'link' => 'https://example.com/cafe',
            'year' => '2024',
        ],
        ProfileCollection::Certifications => [
            'name' => ['ar' => 'شهادة تصميم تجربة المستخدم', 'en' => 'UX Design Certificate'],
            'issuer' => ['ar' => 'جوجل', 'en' => ''],
            'issued_month' => '5',
            'issued_year' => '2022',
            'expiry_month' => '',
            'expiry_year' => '',
            'credential_url' => 'https://example.com/credential/123',
        ],
        ProfileCollection::Locations => [
            'name' => ['ar' => 'عيادة المعادي', 'en' => 'Maadi clinic'],
            'address' => ['ar' => '١٢ شارع ٩، المعادي', 'en' => ''],
            'map_url' => 'https://maps.google.com/?q=Maadi',
            'phone' => '01012345678',
            'has_hours' => '1',
            'hours' => [
                'sat' => ['open' => '1', 'opens' => '10:00', 'closes' => '14:00', 'opens_2' => '17:00', 'closes_2' => '21:00'],
                'fri' => ['open' => '0', 'opens' => '', 'closes' => ''],
            ],
        ],
    };

    return [...$form, ...$overrides];
}

/**
 * A stored item of the list, made by its factory inside the test's workspace.
 *
 * @param  array<string, mixed>  $attributes
 */
function profileListItem(ProfileCollection $collection, array $attributes = []): Model
{
    return inProfileListWorkspace(fn (): Model => $collection->model()::factory()->create($attributes));
}

/**
 * The list's item ids in the owner's order.
 *
 * @return list<string>
 */
function profileListOrder(ProfileCollection $collection): array
{
    return inProfileListWorkspace(fn (): array => $collection->model()::query()->orderBy('sort_order')->pluck('id')->all());
}

/**
 * The list's sort_order values in order.
 *
 * @return list<int>
 */
function profileListPositions(ProfileCollection $collection): array
{
    return inProfileListWorkspace(fn (): array => $collection->model()::query()->orderBy('sort_order')->pluck('sort_order')->map(fn (mixed $position): int => (int) $position)->all());
}

dataset('profile lists', fn (): array => collect(ProfileCollection::cases())
    ->mapWithKeys(fn (ProfileCollection $collection): array => [$collection->value => [$collection]])
    ->all());

describe('every list', function (): void {
    it('sends guests to the sign-in page', function (ProfileCollection $collection): void {
        auth()->logout();

        $this->get(route($collection->route('index')))->assertRedirect(route('login'));
    })->with('profile lists');

    it('invites the owner to add a first item, between the profile pages', function (ProfileCollection $collection): void {
        $this->get(route($collection->route('index')))
            ->assertOk()
            ->assertSeeText(__("profile.collections.{$collection->value}.empty_title"))
            ->assertSee('href="'.route($collection->route('create')).'"', false)
            ->assertSee('aria-label="'.__('profile.nav.label').'"', false)
            ->assertSee('href="'.route('profile.edit').'"', false);
    })->with('profile lists');

    it('opens the new-item form with the main language first', function (ProfileCollection $collection): void {
        $this->get(route($collection->route('create')))
            ->assertOk()
            ->assertSeeInOrder(['العربية', 'English'])
            ->assertSee('name="'.$collection->titleAttribute().'[ar]"', false);
    })->with('profile lists');

    it('adds an item at the end of the list, without storing blank languages', function (ProfileCollection $collection): void {
        profileListItem($collection, ['sort_order' => 4]);

        $this->post(route($collection->route('store')), profileListForm($collection))
            ->assertRedirect(route($collection->route('index')))
            ->assertSessionHas('status', __('profile.item_status.created'));

        $item = inProfileListWorkspace(fn (): ?Model => $collection->model()::query()->orderByDesc('sort_order')->first());
        $title = profileListForm($collection)[$collection->titleAttribute()];

        expect($item?->getAttribute('sort_order'))->toBe(5)
            ->and($item?->getTranslations($collection->titleAttribute()))->toEqual($title);

        $partial = match ($collection) {
            ProfileCollection::Experience => 'organization',
            ProfileCollection::Education => 'institution',
            ProfileCollection::Skills => 'group',
            ProfileCollection::Projects => 'summary',
            ProfileCollection::Certifications => 'issuer',
            ProfileCollection::Locations => 'address',
        };
        expect(array_keys($item?->getTranslations($partial) ?? []))->toBe(['ar']);
    })->with('profile lists');

    it('requires the name in the workspace\'s main language only', function (ProfileCollection $collection): void {
        $title = $collection->titleAttribute();

        $this->post(route($collection->route('store')), profileListForm($collection, [$title => ['ar' => '', 'en' => 'Only English']]))
            ->assertSessionHasErrors("{$title}.ar");

        $this->post(route($collection->route('store')), profileListForm($collection, [$title => ['ar' => 'بالعربية فقط', 'en' => '']]))
            ->assertSessionHasNoErrors();
    })->with('profile lists');

    it('edits an item in place', function (ProfileCollection $collection): void {
        $item = profileListItem($collection, ['sort_order' => 2]);
        $title = $collection->titleAttribute();

        $this->get(route($collection->route('edit'), $item))
            ->assertOk()
            ->assertSee($item->getTranslation($title, 'ar'));

        $this->put(route($collection->route('update'), $item), profileListForm($collection, [$title => ['ar' => 'اسم جديد', 'en' => 'New name']]))
            ->assertRedirect(route($collection->route('index')))
            ->assertSessionHas('status', __('profile.item_status.updated'));

        $item->refresh();
        expect($item->getTranslations($title))->toEqual(['ar' => 'اسم جديد', 'en' => 'New name'])
            ->and($item->getAttribute('sort_order'))->toBe(2);
    })->with('profile lists');

    it('lists the items in order, named in the dashboard language when they can be, and flags those missing a language the others use', function (ProfileCollection $collection): void {
        $title = $collection->titleAttribute();
        profileListItem($collection, [$title => ['ar' => 'العنصر الثاني'], 'sort_order' => 2]);
        profileListItem($collection, [$title => ['ar' => 'العنصر الأول', 'en' => 'First item'], 'sort_order' => 1]);

        $this->get(route($collection->route('index')))
            ->assertOk()
            ->assertSeeInOrder(['First item', 'العنصر الثاني', __('ui.missing_translation', ['language' => 'English'])]);
    })->with('profile lists');

    it('moves an item up and down, keeping the order 1…n, and does nothing past either end', function (ProfileCollection $collection): void {
        $a = profileListItem($collection, ['sort_order' => 1]);
        $b = profileListItem($collection, ['sort_order' => 5]);
        $c = profileListItem($collection, ['sort_order' => 9]);
        $position = fn (Model $item): string => route('profile.items.position', ['collection' => $collection->value, 'item' => $item->getKey()]);

        $this->patch($position($c), ['direction' => 'up'])
            ->assertRedirect(route($collection->route('index')))
            ->assertSessionHas('status', __('profile.item_status.moved'));
        expect(profileListOrder($collection))->toBe([$a->getKey(), $c->getKey(), $b->getKey()])
            ->and(profileListPositions($collection))->toBe([1, 2, 3]);

        $this->patch($position($a), ['direction' => 'down']);
        expect(profileListOrder($collection))->toBe([$c->getKey(), $a->getKey(), $b->getKey()]);

        $this->patch($position($c), ['direction' => 'up']);
        $this->patch($position($b), ['direction' => 'down']);
        expect(profileListOrder($collection))->toBe([$c->getKey(), $a->getKey(), $b->getKey()]);

        $this->patch($position($a), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
    })->with('profile lists');

    it('deletes an item and closes the gap in the order', function (ProfileCollection $collection): void {
        $a = profileListItem($collection, ['sort_order' => 1]);
        $b = profileListItem($collection, ['sort_order' => 2]);
        $c = profileListItem($collection, ['sort_order' => 3]);

        $this->delete(route($collection->route('destroy'), $b))
            ->assertRedirect(route($collection->route('index')))
            ->assertSessionHas('status', __('profile.item_status.deleted'));

        expect(profileListOrder($collection))->toBe([$a->getKey(), $c->getKey()])
            ->and(profileListPositions($collection))->toBe([1, 2]);
    })->with('profile lists');

    it('takes no new item once the list is full', function (ProfileCollection $collection): void {
        inProfileListWorkspace(fn (): mixed => $collection->model()::factory()->count(ProfileCollection::MAX_ITEMS)->create());

        $this->post(route($collection->route('store')), profileListForm($collection))
            ->assertSessionHasErrors([$collection->titleAttribute().'.ar' => __('profile.validation.list_full', ['max' => ProfileCollection::MAX_ITEMS])]);

        expect(inProfileListWorkspace(fn (): int => $collection->model()::query()->count()))->toBe(ProfileCollection::MAX_ITEMS);
    })->with('profile lists');

    it('keeps the items inside their workspace', function (ProfileCollection $collection): void {
        workspaceIsolation(fn (): Model => $collection->model()::factory()->create())
            ->list(route($collection->route('index')), fn (Model $item): string => $item->getTranslation($collection->titleAttribute(), 'en'))
            ->view(fn (Model $item): string => route($collection->route('edit'), $item))
            ->update(fn (Model $item): string => route($collection->route('update'), $item), profileListForm($collection))
            ->update(fn (Model $item): string => route('profile.items.position', ['collection' => $collection->value, 'item' => $item->getKey()]), ['direction' => 'up'], 'PATCH')
            ->delete(fn (Model $item): string => route($collection->route('destroy'), $item))
            ->assert();
    })->with('profile lists');
});

it('answers 404 for a list that does not exist', function (): void {
    $item = profileListItem(ProfileCollection::Skills);

    $this->patch(route('profile.items.position', ['collection' => 'hobbies', 'item' => $item->getKey()]), ['direction' => 'up'])->assertNotFound();
    $this->patch(route('profile.items.position', ['collection' => 'experience', 'item' => $item->getKey()]), ['direction' => 'up'])->assertNotFound();
});

it('links every list from the basics page', function (): void {
    $response = $this->get(route('profile.edit'))->assertOk();

    foreach (ProfileCollection::cases() as $collection) {
        $response->assertSee('href="'.route($collection->route('index')).'"', false);
    }
});

describe('experience', function (): void {
    it('stores a current role without an end, whatever the end fields hold', function (): void {
        $this->post(route('profile.experience.store'), profileListForm(ProfileCollection::Experience, ['is_current' => '1', 'end_month' => '13', 'end_year' => 'soon']))
            ->assertSessionHasNoErrors();

        $role = inProfileListWorkspace(fn (): ?Experience => Experience::query()->first());
        expect($role?->is_current)->toBeTrue()
            ->and($role?->end_year)->toBeNull()
            ->and($role?->end_month)->toBeNull()
            ->and([$role?->start_year, $role?->start_month])->toBe([2021, 3]);
    });

    it('clears the end when a role becomes current again', function (): void {
        $role = profileListItem(ProfileCollection::Experience, ['is_current' => false, 'end_year' => 2023, 'end_month' => 6]);

        $this->put(route('profile.experience.update', $role), profileListForm(ProfileCollection::Experience, ['is_current' => '1']))->assertSessionHasNoErrors();

        expect($role->fresh()?->end_year)->toBeNull();
    });

    it('validates the role form', function (array $overrides, string $failing): void {
        $this->post(route('profile.experience.store'), profileListForm(ProfileCollection::Experience, $overrides))->assertSessionHasErrors($failing);
    })->with([
        'no start month' => [['start_month' => ''], 'start_month'],
        'a thirteenth month' => [['start_month' => '13'], 'start_month'],
        'a start year long ago' => [['start_year' => '1900'], 'start_year'],
        'no end for a past role' => [['end_year' => ''], 'end_year'],
        'an end before the start' => [['end_year' => '2021', 'end_month' => '1'], 'end_year'],
        'a role too long' => [['role' => ['ar' => str_repeat('أ', 121)]], 'role.ar'],
        'an unknown language' => [['role' => ['ar' => 'مصممة', 'fr' => 'Designer']], 'role'],
    ]);

    it('lists a role with where and when, in the dashboard language', function (): void {
        app()->setLocale('en');
        $this->workspace->owner->update(['locale' => 'en']);
        profileListItem(ProfileCollection::Experience);
        profileListItem(ProfileCollection::Experience, ['role' => ['en' => 'Designer'], 'organization' => ['en' => 'Acme'], 'is_current' => false, 'start_year' => 2018, 'start_month' => 1, 'end_year' => 2020, 'end_month' => 12]);

        $this->get(route('profile.experience.index'))
            ->assertSeeText('Nile Studio · March 2021 – Present')
            ->assertSeeText('Acme · January 2018 – December 2020');
    });
});

describe('education', function (): void {
    it('accepts a degree with no years, or with the end year only', function (array $years, array $stored): void {
        $this->post(route('profile.education.store'), profileListForm(ProfileCollection::Education, $years))->assertSessionHasNoErrors();

        $degree = inProfileListWorkspace(fn (): ?Education => Education::query()->first());
        expect([$degree?->start_year, $degree?->end_year])->toBe($stored);
    })->with([
        'no years' => [['start_year' => '', 'end_year' => ''], [null, null]],
        'the year of graduation' => [['start_year' => '', 'end_year' => '2016'], [null, 2016]],
    ]);

    it('refuses an end year before the start year', function (): void {
        $this->post(route('profile.education.store'), profileListForm(ProfileCollection::Education, ['start_year' => '2016', 'end_year' => '2012']))
            ->assertSessionHasErrors(['end_year' => __('profile.validation.end_before_start')]);
    });
});

describe('skills', function (): void {
    it('stores a level from 1 to 5, or none', function (string $level, ?int $stored): void {
        $this->post(route('profile.skills.store'), profileListForm(ProfileCollection::Skills, ['level' => $level]))->assertSessionHasNoErrors();

        expect(inProfileListWorkspace(fn (): ?int => Skill::query()->first()?->level))->toBe($stored);
    })->with([
        'no level' => ['', null],
        'the top level' => ['5', 5],
    ]);

    it('refuses a level outside 1 to 5', function (string $level): void {
        $this->post(route('profile.skills.store'), profileListForm(ProfileCollection::Skills, ['level' => $level]))->assertSessionHasErrors('level');
    })->with(['0', '6', 'expert']);
});

describe('projects', function (): void {
    it('refuses a link that is not a web address', function (string $link): void {
        $this->post(route('profile.projects.store'), profileListForm(ProfileCollection::Projects, ['link' => $link]))->assertSessionHasErrors('link');
    })->with(['javascript:alert(1)', 'not a link', 'ftp://example.com/file']);

    it('stores a project without a link or a year', function (): void {
        $this->post(route('profile.projects.store'), profileListForm(ProfileCollection::Projects, ['link' => '', 'year' => '']))->assertSessionHasNoErrors();

        $project = inProfileListWorkspace(fn (): ?Project => Project::query()->first());
        expect($project?->link)->toBeNull()
            ->and($project?->year)->toBeNull();
    });
});

describe('certifications', function (): void {
    it('stores a certificate that does not expire, or one without dates', function (array $dates, array $stored): void {
        $this->post(route('profile.certifications.store'), profileListForm(ProfileCollection::Certifications, $dates))->assertSessionHasNoErrors();

        $certificate = inProfileListWorkspace(fn (): ?Certification => Certification::query()->first());
        expect([$certificate?->issued_year, $certificate?->issued_month, $certificate?->expiry_year, $certificate?->expiry_month])->toBe($stored);
    })->with([
        'issued, no expiry' => [[], [2022, 5, null, null]],
        'no dates at all' => [['issued_month' => '', 'issued_year' => ''], [null, null, null, null]],
        'issued and expiring' => [['expiry_month' => '5', 'expiry_year' => '2027'], [2022, 5, 2027, 5]],
    ]);

    it('validates the certificate form', function (array $overrides, string $failing): void {
        $this->post(route('profile.certifications.store'), profileListForm(ProfileCollection::Certifications, $overrides))->assertSessionHasErrors($failing);
    })->with([
        'a month without a year' => [['issued_year' => ''], 'issued_year'],
        'a year without a month' => [['expiry_year' => '2027'], 'expiry_month'],
        'an expiry before the issue' => [['expiry_month' => '1', 'expiry_year' => '2022'], 'expiry_year'],
        'a credential link that is not a web address' => [['credential_url' => 'javascript:alert(1)'], 'credential_url'],
    ]);
});
