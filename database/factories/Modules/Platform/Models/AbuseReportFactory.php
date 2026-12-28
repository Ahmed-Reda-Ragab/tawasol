<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Platform\Models;

use App\Modules\Platform\Enums\AbuseReason;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An open spam report without a reporter email. Give it a website with forWebsite().
 *
 * @extends Factory<AbuseReport>
 */
class AbuseReportFactory extends Factory
{
    /** @var class-string<AbuseReport> */
    protected $model = AbuseReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => null,
            'website_slug' => 'site-'.fake()->lexify('????????'),
            'reason' => AbuseReason::Spam,
            'details' => fake()->sentence(),
            'reporter_email' => null,
            'ip_hash' => hash('sha256', fake()->ipv4()),
        ];
    }

    public function forWebsite(Website $website): static
    {
        return $this->state(['website_id' => $website->id, 'website_slug' => $website->slug]);
    }

    public function withStatus(AbuseReportStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
