<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A contact who first wrote through a website form, with an email and an
 * Egyptian mobile number. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /** @var class-string<Contact> */
    protected $model = Contact::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();
        $mobile = '10'.fake()->unique()->numerify('########');

        return [
            'name' => fake()->name(),
            'email' => $email,
            'email_normalized' => strtolower($email),
            'phone' => '0'.$mobile,
            'phone_e164' => '+20'.$mobile,
            'locale' => 'ar',
            'lifecycle_stage' => ContactLifecycleStage::Lead,
            'source_origin' => LeadOrigin::Form,
            'first_seen_at' => now(),
            'last_activity_at' => now(),
        ];
    }

    /**
     * With only the given email and phone (either may be null), the way the intake stores them.
     */
    public function reachableAt(?string $email, ?string $phoneE164): static
    {
        return $this->state([
            'email' => $email,
            'email_normalized' => $email !== null ? strtolower($email) : null,
            'phone' => $phoneE164,
            'phone_e164' => $phoneE164,
        ]);
    }
}
