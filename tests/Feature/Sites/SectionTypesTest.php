<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;

it('offers the five Phase 1 sections first, each with a Minimal or shared view for every variant', function (): void {
    $types = app(SectionRegistry::class)->all();

    expect(array_slice(array_keys($types), 0, 5))->toBe(['hero', 'about', 'services', 'contact', 'social']);

    foreach ($types as $type) {
        foreach ($type->variants() as $variant) {
            expect(View::exists("sites.themes.minimal.sections.{$type->key()}.{$variant}") || View::exists("sites.sections.{$type->key()}.{$variant}"))
                ->toBeTrue("{$type->key()}.{$variant} has no view");
        }
    }
});

it('starts every section with defaults in the website language that pass its own rules', function (Locale $locale): void {
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    foreach (app(SectionRegistry::class)->all() as $type) {
        $defaults = $type->defaults($locale, 'freelancer');

        expect(Validator::make($defaults, $type->rules())->passes())->toBeTrue("{$type->key()} defaults are invalid");
    }

    expect(app(SectionRegistry::class)->find('services')?->defaults($locale, 'freelancer')['title'])
        ->toBe($locale === Locale::Arabic ? 'خدماتي' : 'My services');
})->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

it('lists services from the catalog with the picked ids and limit', function (?array $binding, ?array $ids, int $limit): void {
    $catalog = Mockery::mock(ServiceCatalog::class);
    $catalog->shouldReceive('active')->once()->with(Locale::English, $ids, $limit)->andReturn([]);
    $this->app->instance(ServiceCatalog::class, $catalog);

    $services = app(SectionRegistry::class)->find('services');

    expect($services?->viewData([], $binding, new SiteContext(Locale::English, null)))->toBe(['services' => []]);
})->with([
    'the default binding' => [['source' => 'catalog.services', 'ids' => null, 'limit' => 6], null, 6],
    'picked services' => [['source' => 'catalog.services', 'ids' => ['01A', '01B'], 'limit' => 3], ['01A', '01B'], 3],
    'no binding' => [null, null, 6],
    'a malformed binding' => [['ids' => 'all', 'limit' => -1], null, 6],
]);
