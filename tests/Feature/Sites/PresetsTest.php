<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;

it('offers the Freelancer preset on the Minimal theme with the five sections', function (): void {
    $preset = app(PresetRegistry::class)->find('freelancer');

    expect(array_keys(app(PresetRegistry::class)->all()))->toBe(['freelancer'])
        ->and($preset?->template)->toBe('minimal')
        ->and($preset?->sections)->toBe(['hero', 'about', 'services', 'contact', 'social'])
        ->and($preset?->name(Locale::Arabic))->toBe('موقع فريلانسر')
        ->and($preset?->name(Locale::English))->toBe('Freelancer website');
});

it('gives every preset section valid demo copy in each language, over the type defaults', function (Locale $locale, string $contactTitle): void {
    $sections = app(SectionRegistry::class);

    foreach (app(PresetRegistry::class)->all() as $preset) {
        foreach ($preset->sections as $key) {
            $type = $sections->find($key);
            $content = $preset->content($type, $locale);

            expect(Validator::make($content, $type->rules())->passes())->toBeTrue("{$preset->key}.{$key} demo copy is invalid")
                ->and(View::exists("sites.themes.{$preset->template}.sections.{$key}.{$type->variants()[0]}"))->toBeTrue();
        }
    }

    $contact = app(PresetRegistry::class)->find('freelancer')?->content($sections->find('contact'), $locale);

    expect($contact['title'])->toBe($contactTitle)
        ->and($contact['show_email'])->toBeTrue();
})->with([
    'Arabic' => [Locale::Arabic, 'عندك مشروع؟'],
    'English' => [Locale::English, 'Have a project in mind?'],
]);

it('refuses a preset with an unknown section type or a taken key', function (Preset $preset, string $message): void {
    $registry = new PresetRegistry(app(SectionRegistry::class));
    $registry->register(new Preset('consultant', 'minimal', ['hero']));

    expect(fn () => $registry->register($preset))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'unknown section' => [new Preset('portfolio', 'minimal', ['hero', 'guestbook']), 'unknown section type [guestbook]'],
    'taken key' => [new Preset('consultant', 'minimal', ['about']), 'already registered'],
]);
