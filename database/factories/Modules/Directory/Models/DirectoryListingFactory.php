<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Directory\Models;

use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A designer in Cairo. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<DirectoryListing>
 */
class DirectoryListingFactory extends Factory
{
    /** @var class-string<DirectoryListing> */
    protected $model = DirectoryListing::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'category' => 'design',
            'governorate' => 'cairo',
            'works_online' => false,
            'listed_at' => now(),
        ];
    }
}
