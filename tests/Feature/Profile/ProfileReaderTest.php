<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;

it('has nothing to show before the workspace has a profile', function (): void {
    enterWorkspace();

    expect(app(ProfileReader::class)->current(Locale::Arabic))->toBeNull();
});

it('shows the profile in the requested language', function (): void {
    enterWorkspace();
    ProfessionalProfile::factory()->create([
        'social_links' => [
            ['platform' => 'linkedin', 'url' => 'https://linkedin.com/in/sara'],
            ['platform' => 'website', 'url' => 'https://sara.design'],
        ],
    ]);
    app()->setLocale('ar');

    $card = app(ProfileReader::class)->current(Locale::English);

    expect($card?->name)->toBe('Sara Mansour')
        ->and($card?->headline)->toBe('Brand identity designer')
        ->and($card?->initials())->toBe('S')
        ->and($card?->socialLinks[0]->label)->toBe('LinkedIn')
        ->and($card?->socialLinks[0]->url)->toBe('https://linkedin.com/in/sara')
        ->and($card?->socialLinks[1]->label)->toBe('Personal website');
});

it('never mixes languages, except to keep a name on the page', function (): void {
    enterWorkspace();
    ProfessionalProfile::factory()->onlyIn('ar')->create();

    $card = app(ProfileReader::class)->current(Locale::English);

    expect($card?->name)->toBe('سارة منصور')
        ->and($card?->headline)->toBeNull()
        ->and($card?->bio)->toBeNull();
});
