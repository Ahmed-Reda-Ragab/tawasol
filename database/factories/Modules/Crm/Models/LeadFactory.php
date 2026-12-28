<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A new lead from a website's contact form, without a stored submission.
 * Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /** @var class-string<Lead> */
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'website_id' => Website::factory(),
            'origin' => LeadOrigin::Form,
            'form_type' => FormType::Contact,
            'status' => LeadStatus::New,
            'message' => fake()->sentence(),
        ];
    }

    public function withStatus(LeadStatus $status): static
    {
        return $this->state(['status' => $status, 'status_changed_at' => $status === LeadStatus::New ? null : now()]);
    }

    public function ofType(FormType $type): static
    {
        return $this->state(['form_type' => $type]);
    }
}
