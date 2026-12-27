<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\LocalizedFormatter;

// ICU separates the currency with a no-break space and wraps Arabic amounts in right-to-left marks.
it('shows the price the way the owner chose', function (PriceType $type, string $locale, ?string $expected): void {
    enterWorkspace();
    app()->setLocale($locale);
    $service = Service::factory()->priced($type, 150050)->create();

    expect($service->formattedPrice(new LocalizedFormatter(Locale::from($locale), 'Africa/Cairo')))->toBe($expected);
})->with([
    'fixed, English' => [PriceType::Fixed, 'en', "EGP\u{00A0}1,500.50"],
    'starting at, English' => [PriceType::StartingAt, 'en', "From EGP\u{00A0}1,500.50"],
    'hourly, English' => [PriceType::Hourly, 'en', "EGP\u{00A0}1,500.50 / hour"],
    'on request, English' => [PriceType::OnRequest, 'en', 'Price on request'],
    'hidden' => [PriceType::Hidden, 'en', null],
    'starting at, Arabic' => [PriceType::StartingAt, 'ar', "يبدأ من \u{200F}1,500.50\u{00A0}ج.م.\u{200F}"],
    'on request, Arabic' => [PriceType::OnRequest, 'ar', 'السعر حسب الطلب'],
]);

it('lists services in the owner\'s order, then oldest first', function (): void {
    enterWorkspace();
    $second = Service::factory()->create(['sort_order' => 2]);
    $firstOlder = Service::factory()->create(['sort_order' => 1, 'created_at' => now()->subDay()]);
    $firstNewer = Service::factory()->create(['sort_order' => 1]);

    expect(Service::query()->ordered()->pluck('id')->all())->toBe([$firstOlder->id, $firstNewer->id, $second->id]);
});
