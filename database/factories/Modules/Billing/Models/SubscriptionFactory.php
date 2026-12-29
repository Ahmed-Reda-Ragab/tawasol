<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Billing\Models;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\PlanSync;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A prepaid Pro subscription paid for a month, half of it left. Syncs the plans first when
 * the database has none. Create it inside the workspace that owns it.
 *
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /** @var class-string<Subscription> */
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => fn (): int => self::planId('pro'),
            'status' => SubscriptionStatus::Active,
            'billing_mode' => BillingMode::Prepaid,
            'period_months' => 1,
            'currency' => 'EGP',
            'current_period_start' => now()->subDays(15),
            'current_period_end' => now()->addDays(15),
            'gateway' => 'manual',
        ];
    }

    /**
     * The id of the plan with this key, syncing the plans first when they are not in the database.
     */
    public static function planId(string $key): int
    {
        $id = Plan::query()->where('key', $key)->value('id');

        if ($id === null) {
            app(PlanSync::class)->sync();
            $id = Plan::query()->where('key', $key)->value('id');
        }

        return (int) $id;
    }

    public function onPlan(string $key): static
    {
        return $this->state(fn (array $attributes): array => ['plan_id' => self::planId($key)]);
    }

    public function trialing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubscriptionStatus::Trialing,
            'period_months' => null,
            'currency' => null,
            'trial_ends_at' => now()->addDays(7),
            'current_period_start' => now()->subDays(7),
            'current_period_end' => now()->addDays(7),
            'gateway' => null,
        ]);
    }

    public function recurring(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_mode' => BillingMode::Recurring,
            'gateway' => 'fake',
            'gateway_subscription_ref' => 'fake_sub_'.fake()->unique()->numerify('######'),
        ]);
    }

    public function pastDue(): static
    {
        return $this->recurring()->state(fn (array $attributes): array => [
            'status' => SubscriptionStatus::PastDue,
            'current_period_end' => now()->subDay(),
            'past_due_since' => now()->subDay(),
        ]);
    }

    public function grace(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubscriptionStatus::Grace,
            'current_period_start' => now()->subMonth()->subDays(2),
            'current_period_end' => now()->subDays(2),
            'grace_ends_at' => now()->addDays(5),
        ]);
    }

    public function canceled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubscriptionStatus::Canceled,
            'cancel_at_period_end' => true,
            'canceled_at' => now()->subDay(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SubscriptionStatus::Expired,
            'current_period_start' => now()->subMonths(2),
            'current_period_end' => now()->subMonth(),
            'grace_ends_at' => now()->subMonth()->addDays(7),
            'ended_at' => now()->subMonth()->addDays(7),
        ]);
    }
}
