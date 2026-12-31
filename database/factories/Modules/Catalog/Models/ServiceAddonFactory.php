<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Catalog\Models;

use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual add-on of a service. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<ServiceAddon>
 */
class ServiceAddonFactory extends Factory
{
    /** @var class-string<ServiceAddon> */
    protected $model = ServiceAddon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'service_id' => Service::factory(),
            'name' => ['ar' => "إضافة {$number}", 'en' => "Add-on {$number}"],
            'price_amount' => 20000,
            'sort_order' => 0,
        ];
    }
}
