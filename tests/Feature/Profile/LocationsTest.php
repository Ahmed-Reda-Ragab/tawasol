<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\OpeningDay;
use App\Modules\Profile\Models\Location;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/*
 * Locations and working hours (P3-15). The behaviour every profile list shares (order,
 * languages, isolation) runs in ProfileListsPagesTest; these are the location's own rules.
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * A filled location form; $overrides replace its values.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function locationForm(array $overrides = []): array
{
    return [
        'name' => ['ar' => 'عيادة المعادي', 'en' => 'Maadi clinic'],
        'address' => ['ar' => '١٢ شارع ٩، المعادي', 'en' => '12 Road 9, Maadi'],
        'map_url' => 'https://maps.google.com/?q=Maadi',
        'phone' => '01012345678',
        'has_hours' => '1',
        'hours' => [
            'sat' => ['open' => '1', 'opens' => '10:00', 'closes' => '14:00', 'opens_2' => '17:00', 'closes_2' => '21:00'],
            'sun' => ['open' => '1', 'opens' => '09:00', 'closes' => '17:00', 'opens_2' => '', 'closes_2' => ''],
            'fri' => ['open' => '0', 'opens' => '09:00', 'closes' => '17:00'],
        ],
        ...$overrides,
    ];
}

/**
 * The stored location, read inside the test's workspace.
 */
function storedLocation(): ?Location
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): ?Location => Location::query()->latest('id')->first());
}

it('stores the hours of every weekday, a closed day without periods, and the phone in E.164', function (): void {
    $this->post(route('profile.locations.store'), locationForm())->assertSessionHasNoErrors();

    $location = storedLocation();

    expect($location?->phone)->toBe('+201012345678')
        ->and($location?->map_url)->toBe('https://maps.google.com/?q=Maadi')
        ->and($location?->hours)->toEqual([
            'sat' => [['10:00', '14:00'], ['17:00', '21:00']],
            'sun' => [['09:00', '17:00']],
            'mon' => [],
            'tue' => [],
            'wed' => [],
            'thu' => [],
            'fri' => [],
        ])
        ->and($location?->openWeekdays())->toBe([6, 7]);
});

it('keeps no hours when the owner turns them off', function (): void {
    $this->post(route('profile.locations.store'), locationForm(['has_hours' => '0']))->assertSessionHasNoErrors();

    expect(storedLocation()?->hours)->toBeNull()
        ->and(storedLocation()?->openWeekdays())->toBeNull();
});

it('refuses hours that do not make sense', function (array $hours, string $error): void {
    $this->post(route('profile.locations.store'), locationForm(['hours' => $hours]))->assertSessionHasErrors($error);

    expect(storedLocation())->toBeNull();
})->with([
    'no open day' => [['sat' => ['open' => '0']], 'has_hours'],
    'an open day without times' => [['sat' => ['open' => '1', 'opens' => '', 'closes' => '']], 'hours.sat.opens'],
    'closing before opening' => [['sat' => ['open' => '1', 'opens' => '14:00', 'closes' => '10:00']], 'hours.sat.closes'],
    'half a second period' => [['sat' => ['open' => '1', 'opens' => '10:00', 'closes' => '14:00', 'opens_2' => '17:00', 'closes_2' => '']], 'hours.sat.closes_2'],
    'a second period inside the first' => [['sat' => ['open' => '1', 'opens' => '10:00', 'closes' => '14:00', 'opens_2' => '13:00', 'closes_2' => '18:00']], 'hours.sat.opens_2'],
    'not a time' => [['sat' => ['open' => '1', 'opens' => '10am', 'closes' => '14:00']], 'hours.sat.opens'],
]);

it('accepts only an https map link and a real phone number', function (string $field, string $value): void {
    $this->post(route('profile.locations.store'), locationForm([$field => $value]))->assertSessionHasErrors($field);
})->with([
    'an http map link' => ['map_url', 'http://maps.google.com/?q=Maadi'],
    'a javascript link' => ['map_url', 'javascript:alert(1)'],
    'a phone that is not a number' => ['phone', '12'],
]);

it('shows the stored hours again on the edit page', function (): void {
    $location = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): Location => Location::factory()->create());

    $this->get(route('profile.locations.edit', $location))
        ->assertOk()
        ->assertSee('name="hours[sun][opens_2]"', false)
        ->assertSee('value="17:00"', false)
        ->assertSeeText('Friday');
});

describe('the contract', function (): void {
    beforeEach(function (): void {
        enterWorkspace($this->workspace);
    });

    it('reads each location in the page language with its week written out, Saturday first', function (Locale $locale, string $name, string $sunday, string $closed): void {
        Location::factory()->create();

        $card = app(ProfileCollections::class)->locations($locale)[0];

        expect($card->name)->toBe($name)
            ->and($card->phone)->toBe('+201012345678')
            ->and($card->phoneDisplay)->toBe('+20 10 12345678')
            ->and($card->hasHours())->toBeTrue()
            ->and(array_map(fn (OpeningDay $day): string => $day->day, $card->hours))->toBe(['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'])
            ->and($card->hours[1]->text)->toBe($sunday)
            ->and($card->hours[6]->isClosed())->toBeTrue()
            ->and($card->hours[6]->text)->toBe($closed)
            ->and($card->hours[6]->isoDay)->toBe(5);
    })->with([
        'Arabic' => [Locale::Arabic, 'عيادة المعادي', '10:00 – 14:00 · 17:00 – 21:00', 'مغلق'],
        'English' => [Locale::English, 'Maadi clinic', '10:00 AM – 2:00 PM · 5:00 PM – 9:00 PM', 'Closed'],
    ]);

    it('gives no hours for a location that publishes none, and leaves out one not named in the language', function (): void {
        Location::factory()->withoutHours()->create(['sort_order' => 1]);
        Location::factory()->onlyIn('ar')->create(['sort_order' => 2]);

        $cards = app(ProfileCollections::class)->locations(Locale::English);

        expect($cards)->toHaveCount(1)
            ->and($cards[0]->hasHours())->toBeFalse();
    });

    it('opens a day when any location is open on it, and knows no closed day without hours', function (): void {
        expect(app(ProfileCollections::class)->openWeekdays())->toBeNull();

        Location::factory()->withoutHours()->create();
        expect(app(ProfileCollections::class)->openWeekdays())->toBeNull();

        Location::factory()->openOn(['sun', 'mon'])->create();
        Location::factory()->openOn(['mon', 'sat'])->create();

        expect(app(ProfileCollections::class)->openWeekdays())->toBe([1, 6, 7]);
    });
});
