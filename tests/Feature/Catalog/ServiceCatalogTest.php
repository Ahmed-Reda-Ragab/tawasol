<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;

function catalogNames(Locale $locale, ?array $ids = null, ?int $limit = null): array
{
    return array_map(static fn ($card): string => $card->name, app(ServiceCatalog::class)->active($locale, $ids, $limit));
}

it('lists active services in the owner\'s order, priced in the page language', function (): void {
    enterWorkspace();
    Service::factory()->create(['name' => ['ar' => 'ثاني', 'en' => 'Second'], 'sort_order' => 2]);
    Service::factory()->priced(PriceType::Hourly, 50000)->create(['name' => ['ar' => 'أول', 'en' => 'First'], 'sort_order' => 1]);
    Service::factory()->inactive()->create(['name' => ['ar' => 'متوقفة', 'en' => 'Paused']]);

    $cards = app(ServiceCatalog::class)->active(Locale::English);

    expect(array_map(fn ($card): string => $card->name, $cards))->toBe(['First', 'Second'])
        ->and($cards[0]->price)->toBe("EGP\u{00A0}500.00 / hour");
});

it('leaves out services not written in the page language', function (): void {
    enterWorkspace();
    Service::factory()->create(['name' => ['ar' => 'عربي فقط']]);
    Service::factory()->create(['name' => ['ar' => 'باللغتين', 'en' => 'Both']]);

    expect(catalogNames(Locale::English))->toBe(['Both'])
        ->and(catalogNames(Locale::Arabic))->toBe(['عربي فقط', 'باللغتين']);
});

it('narrows to chosen services and a limit, keeping the owner\'s order', function (): void {
    enterWorkspace();
    $a = Service::factory()->create(['name' => ['en' => 'A'], 'sort_order' => 1]);
    $b = Service::factory()->create(['name' => ['en' => 'B'], 'sort_order' => 2]);
    $c = Service::factory()->create(['name' => ['en' => 'C'], 'sort_order' => 3]);

    expect(catalogNames(Locale::English, ids: [$c->id, $a->id]))->toBe(['A', 'C'])
        ->and(catalogNames(Locale::English, limit: 2))->toBe(['A', 'B']);
});

it('gives each service its amount alone and how to read it, for a pricing card', function (PriceType $type, string $priceType, ?string $amount): void {
    enterWorkspace();
    Service::factory()->priced($type, 150000)->create(['name' => ['en' => 'Plan']]);

    $card = app(ServiceCatalog::class)->active(Locale::English)[0];

    expect($card->priceType)->toBe($priceType)
        ->and($card->amount)->toBe($amount);
})->with([
    'fixed' => [PriceType::Fixed, ServiceCard::FIXED, "EGP\u{00A0}1,500.00"],
    'starting at' => [PriceType::StartingAt, ServiceCard::STARTING_AT, "EGP\u{00A0}1,500.00"],
    'hourly' => [PriceType::Hourly, ServiceCard::HOURLY, "EGP\u{00A0}1,500.00"],
    'on request' => [PriceType::OnRequest, ServiceCard::ON_REQUEST, null],
    'hidden' => [PriceType::Hidden, ServiceCard::HIDDEN, null],
]);
