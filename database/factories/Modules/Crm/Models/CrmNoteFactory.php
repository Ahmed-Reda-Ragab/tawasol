<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A note on a new contact alone, by a new member. Use forLead() for a note on
 * a lead. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<CrmNote>
 */
class CrmNoteFactory extends Factory
{
    /** @var class-string<CrmNote> */
    protected $model = CrmNote::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'lead_id' => null,
            'author_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }

    /**
     * On the given lead, and so on its contact.
     */
    public function forLead(Lead $lead): static
    {
        return $this->state(['lead_id' => $lead->id, 'contact_id' => $lead->contact_id]);
    }
}
