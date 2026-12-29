<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Models\SpamBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A blocked email. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<SpamBlock>
 */
class SpamBlockFactory extends Factory
{
    /** @var class-string<SpamBlock> */
    protected $model = SpamBlock::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => SpamBlockType::Email,
            'value' => strtolower(fake()->unique()->safeEmail()),
        ];
    }

    /**
     * The hash of an IP address, as the intake stores it.
     */
    public function ip(?string $ipHash = null): static
    {
        return $this->state(['type' => SpamBlockType::Ip, 'value' => $ipHash ?? hash('sha256', fake()->ipv4())]);
    }
}
