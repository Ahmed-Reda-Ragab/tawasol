<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar', 'currency' => 'EGP']);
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
function inOwnWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function serviceForm(array $overrides = []): array
{
    return [
        'name' => ['ar' => 'تصميم هوية بصرية', 'en' => 'Brand identity'],
        'summary' => ['ar' => 'شعار وألوان وخطوط.', 'en' => null],
        'description' => ['ar' => null, 'en' => null],
        'price_type' => 'starting_at',
        'price_amount' => '1500.50',
        'currency' => 'EGP',
        'is_active' => '1',
        ...$overrides,
    ];
}

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('services.index'))->assertRedirect(route('login'));
});

it('invites the owner to add a first service', function (): void {
    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee(__('services.empty.title'));
});

it('opens the new-service form with the workspace currency and the main language first', function (): void {
    $this->get(route('services.create'))
        ->assertOk()
        ->assertSeeInOrder(['العربية', 'English'])
        ->assertSee('value="EGP" selected', false);
});

it('adds a service at the end of the list, storing the amount in minor units', function (): void {
    inOwnWorkspace(fn (): Service => Service::factory()->create(['sort_order' => 4]));

    $this->post(route('services.store'), serviceForm())
        ->assertRedirect(route('services.index'))
        ->assertSessionHas('status', __('services.status.created'));

    $service = inOwnWorkspace(fn (): ?Service => Service::query()->ordered()->get()->last());
    expect($service?->getTranslations('name'))->toBe(['ar' => 'تصميم هوية بصرية', 'en' => 'Brand identity'])
        ->and($service?->getTranslations('summary'))->toBe(['ar' => 'شعار وألوان وخطوط.'])
        ->and($service?->price_type)->toBe(PriceType::StartingAt)
        ->and($service?->price_amount)->toBe(150050)
        ->and($service?->sort_order)->toBe(5)
        ->and($service?->is_active)->toBeTrue();
});

it('validates the service form', function (array $overrides, string $failing): void {
    $this->post(route('services.store'), serviceForm($overrides))->assertSessionHasErrors($failing);
})->with([
    'name missing in the main language' => [['name' => ['en' => 'Brand identity']], 'name.ar'],
    'amount missing for a fixed price' => [['price_type' => 'fixed', 'price_amount' => ''], 'price_amount'],
    'amount with three decimals' => [['price_amount' => '10.555'], 'price_amount'],
    'negative amount' => [['price_amount' => '-5'], 'price_amount'],
    'unknown price type' => [['price_type' => 'barter'], 'price_type'],
    'unknown currency' => [['currency' => 'XYZ'], 'currency'],
]);

it('ignores the amount for prices shown without one', function (): void {
    $this->post(route('services.store'), serviceForm(['price_type' => 'on_request', 'price_amount' => 'anything']))
        ->assertSessionHasNoErrors();

    expect(inOwnWorkspace(fn (): ?int => Service::query()->first()?->price_amount))->toBeNull();
});

it('lists services in order with their price and status', function (): void {
    inOwnWorkspace(function (): void {
        Service::factory()->priced(PriceType::OnRequest)->inactive()->create(['name' => ['ar' => 'استشارة'], 'sort_order' => 2]);
        Service::factory()->priced(PriceType::Fixed, 200000)->create(['name' => ['ar' => 'شعار'], 'sort_order' => 1]);
    });

    $this->get(route('services.index'))
        ->assertOk()
        ->assertSeeInOrder(['شعار', '2,000', 'استشارة', __('services.price.on_request'), __('services.list.inactive')]);
});

it('flags services missing a language that other services use', function (): void {
    inOwnWorkspace(function (): void {
        Service::factory()->create(['name' => ['ar' => 'شعار', 'en' => 'Logo']]);
        Service::factory()->create(['name' => ['ar' => 'استشارة']]);
    });

    $this->get(route('services.index'))->assertSeeText(__('ui.missing_translation', ['language' => 'English']));
});

it('does not flag anything while every service uses one language', function (): void {
    inOwnWorkspace(fn (): Service => Service::factory()->create(['name' => ['ar' => 'شعار']]));

    $this->get(route('services.index'))->assertDontSeeText(__('ui.missing_translation', ['language' => 'English']));
});

it('edits a service and can pause it', function (): void {
    $service = inOwnWorkspace(fn (): Service => Service::factory()->create());

    $this->get(route('services.edit', $service))->assertOk()->assertSee($service->getTranslation('name', 'ar'));

    $this->put(route('services.update', $service), serviceForm(['is_active' => '0', 'price_type' => 'hidden']))
        ->assertRedirect(route('services.index'));

    $service->refresh();
    expect($service->is_active)->toBeFalse()
        ->and($service->price_type)->toBe(PriceType::Hidden)
        ->and($service->price_amount)->toBeNull();
});

it('moves a service up and down, and does nothing past either end', function (): void {
    [$a, $b, $c] = inOwnWorkspace(fn (): array => [
        Service::factory()->create(['sort_order' => 1]),
        Service::factory()->create(['sort_order' => 2]),
        Service::factory()->create(['sort_order' => 3]),
    ]);
    $order = fn (): array => inOwnWorkspace(fn (): array => Service::query()->ordered()->pluck('id')->all());

    $this->patch(route('services.position.update', $c), ['direction' => 'up'])->assertRedirect(route('services.index'));
    expect($order())->toBe([$a->id, $c->id, $b->id]);

    $this->patch(route('services.position.update', $a), ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch(route('services.position.update', $c), ['direction' => 'up']);
    $this->patch(route('services.position.update', $b), ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch(route('services.position.update', $a), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

it('deletes a service softly and takes it off the list', function (): void {
    $service = inOwnWorkspace(fn (): Service => Service::factory()->create(['name' => ['ar' => 'خدمة للحذف']]));

    $this->delete(route('services.destroy', $service))->assertRedirect(route('services.index'));

    $this->get(route('services.index'))->assertDontSee('خدمة للحذف');
    expect(inOwnWorkspace(fn (): bool => Service::withTrashed()->find($service->id)?->trashed() ?? false))->toBeTrue();
});

it('keeps services inside their workspace', function (): void {
    workspaceIsolation(fn (): Service => Service::factory()->create())
        ->list(route('services.index'), fn (Service $service): string => $service->getTranslation('name', 'en'))
        ->view(fn (Service $service): string => route('services.edit', $service))
        ->update(fn (Service $service): string => route('services.update', $service), serviceForm())
        ->update(fn (Service $service): string => route('services.position.update', $service), ['direction' => 'up'], 'PATCH')
        ->delete(fn (Service $service): string => route('services.destroy', $service))
        ->assert();
});
