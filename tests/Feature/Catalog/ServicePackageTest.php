<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
 * Services as packages (S25): what is included, the delivery time, add-ons with a price and
 * one image, from the service form to the catalog other modules read.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = enterWorkspace(Workspace::factory()->create(['default_locale' => 'ar', 'currency' => 'EGP']));
    $this->actingAs($this->workspace->owner);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function packageForm(array $overrides = []): array
{
    return ['name' => ['ar' => 'هوية بصرية', 'en' => 'Brand identity'], 'price_type' => 'fixed', 'price_amount' => '1000', 'currency' => 'EGP', 'is_active' => '1', ...$overrides];
}

/**
 * The only service as stored now.
 */
function storedPackage(): Service
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): Service => Service::query()->with(['addons', 'media'])->sole());
}

it('stores what a package includes, its delivery time and its add-ons', function (): void {
    $this->post(route('services.store'), packageForm([
        'features' => ['ar' => "شعار\n\n  دليل الهوية ", 'en' => 'Logo'],
        'delivery_days' => '7',
        'addons' => [
            ['id' => '', 'name' => ['ar' => 'تسليم سريع', 'en' => 'Express'], 'price' => '250.50'],
            ['id' => '', 'name' => ['ar' => '', 'en' => ''], 'price' => ''],
            ['id' => '', 'name' => ['ar' => 'كروت شخصية', 'en' => null], 'price' => '100'],
        ],
    ]))->assertSessionHasNoErrors();

    $service = storedPackage();

    expect(Service::lines($service->getTranslation('features', 'ar')))->toBe(['شعار', 'دليل الهوية'])
        ->and($service->delivery_days)->toBe(7)
        ->and($service->addons->map(fn (ServiceAddon $addon): array => [$addon->getTranslations('name'), $addon->price_amount])->all())->toBe([
            [['ar' => 'تسليم سريع', 'en' => 'Express'], 25050],
            [['ar' => 'كروت شخصية'], 10000],
        ]);
});

it('keeps, changes, adds and removes add-ons by their id', function (): void {
    $service = Service::factory()->create();
    [$kept, $removed] = ServiceAddon::factory()->count(2)->for($service)->create()->all();

    $this->put(route('services.update', $service), packageForm(['addons' => [
        ['name' => ['ar' => 'جديدة'], 'price' => '5'],
        ['id' => $kept->id, 'name' => ['ar' => 'معدلة'], 'price' => '10'],
    ]]))->assertSessionHasNoErrors();

    $addons = storedPackage()->addons;

    expect($addons->map(fn (ServiceAddon $addon): string => $addon->getTranslation('name', 'ar'))->all())->toBe(['جديدة', 'معدلة'])
        ->and($addons->last()?->id)->toBe($kept->id)
        ->and($addons->modelKeys())->not->toContain($removed->id);
});

it('never touches an add-on of another service or workspace', function (): void {
    $service = Service::factory()->create();
    $sibling = ServiceAddon::factory()->create(['price_amount' => 777]);
    $foreign = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): ServiceAddon => ServiceAddon::factory()->create(['price_amount' => 888]));

    $this->put(route('services.update', $service), packageForm(['addons' => [
        ['id' => $sibling->id, 'name' => ['ar' => 'أ'], 'price' => '1'],
        ['id' => $foreign->id, 'name' => ['ar' => 'ب'], 'price' => '2'],
    ]]))->assertSessionHasNoErrors();

    $amounts = ServiceAddon::withoutWorkspaceScope()->pluck('price_amount', 'id');

    expect($amounts[$sibling->id])->toBe(777)
        ->and($amounts[$foreign->id])->toBe(888)
        ->and($amounts)->toHaveCount(4);
});

it('validates the package details', function (array $overrides, string $failing): void {
    $this->post(route('services.store'), packageForm($overrides))->assertSessionHasErrors($failing);
})->with([
    'thirteen items' => [['features' => ['ar' => implode("\n", range(1, 13))]], 'features.ar'],
    'an item too long' => [['features' => ['ar' => str_repeat('a', 161)]], 'features.ar'],
    'no days' => [['delivery_days' => '0'], 'delivery_days'],
    'an add-on without a price' => [['addons' => [['name' => ['ar' => 'سريع'], 'price' => '']]], 'addons.0.price'],
    'an add-on without a name in the main language' => [['addons' => [['name' => ['en' => 'Fast'], 'price' => '5']]], 'addons.0.name.ar'],
    'eleven add-ons' => [['addons' => array_fill(0, 11, ['name' => ['ar' => 'سريع'], 'price' => '5'])], 'addons'],
    'an SVG image' => fn (): array => [['image' => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')], 'image'],
]);

it('keeps the image private, publishes only webp copies, and replaces or removes it', function (): void {
    $this->post(route('services.store'), packageForm(['image' => UploadedFile::fake()->image('a.png', 1200, 750)]))->assertSessionHasNoErrors();

    $service = storedPackage();
    $media = $service->getFirstMedia(Service::IMAGE);
    Storage::disk('local')->assertExists((string) $media?->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing((string) $media?->getPathRelativeToRoot());

    $image = app(ServiceCatalog::class)->active(Locale::Arabic)[0]->image;
    expect($image?->src)->toEndWith('.webp')->and([$image?->width, $image?->height])->toBe([960, 600]);

    $this->put(route('services.update', $service), packageForm(['image' => UploadedFile::fake()->image('b.jpg', 100, 100)]))->assertSessionHasNoErrors();
    expect(Media::query()->count())->toBe(1)->and(Media::query()->sole()->uuid)->not->toBe($media?->uuid);

    $this->get(route('services.edit', $service))->assertOk()->assertSee('name="remove_image"', false);
    $this->put(route('services.update', $service), packageForm(['remove_image' => '1']))->assertSessionHasNoErrors();
    expect(Media::query()->count())->toBe(0);
});

it('frees the storage of a deleted service\'s image', function (): void {
    $this->post(route('services.store'), packageForm(['image' => UploadedFile::fake()->image('a.png', 100, 100)]));

    $this->delete(route('services.destroy', storedPackage()))->assertRedirect();

    expect(Media::query()->count())->toBe(0);
});

it('refuses an image past the plan\'s storage and leaves the service as it was', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => 1]]);
    $service = Service::factory()->create(['name' => ['ar' => 'قديم']]);

    $this->put(route('services.update', $service), packageForm(['image' => UploadedFile::fake()->image('big.jpg', 50, 50)->size(1100)]))
        ->assertSessionHasErrors(['image' => __('media.validation.storage_full')]);

    expect(storedPackage()->getTranslation('name', 'ar'))->toBe('قديم');
});

it('gives a package in the page language, without add-ons not written in it', function (): void {
    $service = Service::factory()->create(['name' => ['ar' => 'هوية', 'en' => 'Brand'], 'features' => ['en' => "Logo\nGuide"], 'delivery_days' => 3, 'currency' => 'EGP']);
    ServiceAddon::factory()->for($service)->create(['name' => ['ar' => 'عربي فقط'], 'sort_order' => 1]);
    ServiceAddon::factory()->for($service)->create(['name' => ['ar' => 'سريع', 'en' => 'Express'], 'price_amount' => 5000, 'sort_order' => 2]);

    $card = app(ServiceCatalog::class)->active(Locale::English)[0];

    expect($card->features)->toBe(['Logo', 'Guide'])
        ->and($card->deliveryDays)->toBe(3)
        ->and(array_map(fn ($addon): array => [$addon->name, $addon->price], $card->addons))->toBe([['Express', "EGP\u{00A0}50.00"]])
        ->and(app(ServiceCatalog::class)->active(Locale::Arabic)[0]->features)->toBe([]);
});

it('adds the chosen add-ons to the price only when they make one total', function (PriceType $type, ?string $total): void {
    $service = Service::factory()->priced($type, 100000)->create(['currency' => 'EGP']);
    $addon = ServiceAddon::factory()->for($service)->create(['price_amount' => 25000]);
    $other = ServiceAddon::factory()->create();

    $package = app(ServiceCatalog::class)->requested(Locale::English, $service->id, [$addon->id, $other->id, 'forged']);

    expect($package?->addons)->toHaveCount(1)
        ->and($package?->total(new LocalizedFormatter(Locale::English)))->toBe($total);
})->with([
    'fixed' => [PriceType::Fixed, "EGP\u{00A0}1,250.00"],
    'starting at' => [PriceType::StartingAt, "From EGP\u{00A0}1,250.00"],
    'hourly' => [PriceType::Hourly, null],
    'on request' => [PriceType::OnRequest, null],
]);
