<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Analytics\Models;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An editor_opened event with no workspace or user.
 *
 * @extends Factory<ProductEvent>
 */
class ProductEventFactory extends Factory
{
    /** @var class-string<ProductEvent> */
    protected $model = ProductEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ProductEvents::EDITOR_OPENED,
            'properties' => [],
            'occurred_at' => now(),
        ];
    }
}
