<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A tag with a unique word for a name, in the default color. Create it inside
 * a workspace (enterWorkspace()).
 *
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /** @var class-string<Tag> */
    protected $model = Tag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'color' => Tag::COLORS[0],
        ];
    }
}
