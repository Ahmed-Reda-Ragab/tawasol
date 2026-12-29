<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Billing\Models;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A pending manual payment for a month of Pro in Egyptian pounds. Create it inside the
 * workspace that owns it.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /** @var class-string<Payment> */
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => fn (): int => SubscriptionFactory::planId('pro'),
            'amount' => 19900,
            'currency' => 'EGP',
            'period_months' => 1,
            'billing_mode' => BillingMode::Prepaid,
            'status' => PaymentStatus::Pending,
            'gateway' => 'manual',
            'reference' => 'TW-'.Str::upper(Str::random(8)),
        ];
    }

    public function onPlan(string $key): static
    {
        return $this->state(fn (array $attributes): array => ['plan_id' => SubscriptionFactory::planId($key)]);
    }

    /**
     * Paid, with a receipt number.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PaymentStatus::Paid])
            ->afterMaking(static function (Payment $payment): void {
                $payment->paid_at = now();
                $payment->receipt_number = 'TW-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT);
            });
    }
}
