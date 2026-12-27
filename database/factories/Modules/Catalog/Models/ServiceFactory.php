<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active bilingual service with a fixed price. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /** @var class-string<Service> */
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'name' => ['ar' => "خدمة {$number}", 'en' => "Service {$number}"],
            'summary' => ['ar' => 'وصف قصير للخدمة.', 'en' => 'A short description of the service.'],
            'description' => null,
            'price_type' => PriceType::Fixed,
            'price_amount' => fake()->numberBetween(5, 500) * 10000,
            'currency' => 'EGP',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function priced(PriceType $type, ?int $amount = null): static
    {
        return $this->state(['price_type' => $type, 'price_amount' => $type->hasAmount() ? ($amount ?? 150000) : null]);
    }
}
