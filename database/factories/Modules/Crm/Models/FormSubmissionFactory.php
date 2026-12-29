<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A clean, unprocessed Arabic contact-form submission. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    /** @var class-string<FormSubmission> */
    protected $model = FormSubmission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'form_type' => FormType::Contact,
            'locale' => 'ar',
            'answers' => [
                ['key' => 'name', 'label' => 'الاسم', 'value' => fake()->name(), 'type' => 'text'],
                ['key' => 'message', 'label' => 'رسالتك', 'value' => 'أرغب في الاستفسار عن خدماتكم.', 'type' => 'textarea'],
            ],
            'ip_hash' => hash('sha256', fake()->ipv4()),
            'user_agent' => fake()->userAgent(),
            'spam_verdict' => SpamVerdict::Clean,
        ];
    }

    public function spam(): static
    {
        return $this->state(['spam_verdict' => SpamVerdict::Spam, 'processed_at' => now()]);
    }

    /**
     * Held in the spam folder for the given reason (P3-08), with a name, an email and a message.
     */
    public function held(SpamReason $reason = SpamReason::TooFast): static
    {
        return $this->spam()->state(fn (): array => [
            'spam_reason' => $reason,
            'answers' => [
                ['key' => 'name', 'label' => 'الاسم', 'value' => fake()->name(), 'type' => 'text'],
                ['key' => 'email', 'label' => 'البريد الإلكتروني', 'value' => fake()->unique()->safeEmail(), 'type' => 'email'],
                ['key' => 'message', 'label' => 'رسالتك', 'value' => 'أرغب في الاستفسار عن خدماتكم.', 'type' => 'textarea'],
            ],
        ]);
    }
}
