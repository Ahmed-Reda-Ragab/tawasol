<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Contracts\Subscriptions;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Plan;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Lang;

/**
 * What the billing parts of other pages show, for the current workspace (S16-05, S16-06):
 * the "Plan and usage" card (<x-billing.usage-card />), the upgrade prompt at a limit
 * (<x-billing.upgrade-prompt entitlement="websites.max" />, also drawn by the flash messages
 * when a redirect carries session('upgrade')), and the shell's billing banner.
 */
final class BillingViews
{
    /**
     * The usage meters, in this order.
     *
     * @var list<string>
     */
    public const array METERS = ['websites.max', 'websites.published.max', 'storage.mb'];

    /**
     * A meter turns amber from this share of its limit.
     */
    private const int WARNING_PERCENT = 80;

    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly Entitlements $entitlements,
        private readonly Subscriptions $subscriptions,
        private readonly PlanCatalog $catalog,
        private readonly Downgrades $downgrades,
    ) {}

    /**
     * The plan and its meters, or null outside a workspace.
     *
     * @return array{plan: string, planName: string, statusLabel: string|null, statusColor: string|null, endsAt: string|null, meters: list<array{key: string, label: string, used: int, limit: int|null, percent: int|null, level: string, text: string}>}|null
     */
    public function usage(): ?array
    {
        $workspace = $this->current->get();

        if ($workspace === null) {
            return null;
        }

        $plan = $this->entitlements->for($workspace);
        $summary = $this->subscriptions->summaryFor($workspace);
        $format = LocalizedFormatter::current();
        $meters = [];

        foreach (self::METERS as $key) {
            $limit = $plan->limit($key);
            $used = $plan->used($key);
            $percent = $limit === null ? null : ($limit < 1 ? 100 : (int) min(100, ceil($used / $limit * 100)));
            $name = str_replace('.', '_', $key);

            $meters[] = [
                'key' => $key,
                'label' => __('billing.meters.'.$name.'.label'),
                'used' => $used,
                'limit' => $limit,
                'percent' => $percent,
                'level' => match (true) {
                    $percent === null => 'ok',
                    $percent >= 100 => 'full',
                    $percent >= self::WARNING_PERCENT => 'warning',
                    default => 'ok',
                },
                'text' => $limit === null
                    ? __('billing.meters.'.$name.'.unlimited', ['used' => $format->number($used)])
                    : __('billing.meters.'.$name.'.used', ['used' => $format->number($used), 'limit' => $format->number($limit)]),
            ];
        }

        return [
            'plan' => $plan->plan,
            'planName' => $summary->planName,
            'statusLabel' => $summary->beta ? __('billing.beta_plan') : $summary->statusLabel,
            'statusColor' => $summary->beta ? 'brand' : $summary->statusColor,
            'endsAt' => $summary->endsAt !== null ? $format->date($summary->endsAt) : null,
            'meters' => $meters,
        ];
    }

    /**
     * The upgrade prompt for a limit or feature the workspace just hit: what the plan allows,
     * the plan that offers more (when there is one), and the plans page.
     *
     * @return array{message: string, url: string, action: string}
     */
    public function prompt(string $entitlement): array
    {
        $workspace = $this->current->require();
        $plan = $this->entitlements->for($workspace);
        $name = str_replace('.', '_', $entitlement);
        $isLimit = Lang::has('billing.upgrade.limits.'.$name);
        $limit = $isLimit ? $plan->limit($entitlement) : null;
        $better = $this->betterPlan($plan->plan, $entitlement, $isLimit, $limit);

        $message = $isLimit
            ? trans_choice('billing.upgrade.limits.'.$name, (int) $limit, ['limit' => LocalizedFormatter::current()->number((int) $limit), 'plan' => $this->catalog->name($plan->plan)])
            : __(Lang::has('billing.upgrade.features.'.$name) ? 'billing.upgrade.features.'.$name : 'billing.upgrade.features.default', ['plan' => $this->catalog->name($plan->plan)]);

        if ($better !== null) {
            $message .= ' '.__('billing.upgrade.better', ['plan' => $better->getTranslation('name', app()->getLocale())]);
        }

        return ['message' => $message, 'url' => route('billing.plans.index'), 'action' => __('billing.upgrade.action')];
    }

    /**
     * What the shell's banner says about billing, or null: websites to choose before a
     * downgrade, a failed renewal, or a grace period.
     *
     * @return array{message: string, url: string, action: string}|null
     */
    public function banner(): ?array
    {
        $workspace = $this->current->get();

        if ($workspace === null) {
            return null;
        }

        $format = LocalizedFormatter::current();
        $choice = $this->downgrades->choice();

        if ($choice !== null) {
            return [
                'message' => trans_choice('billing.banner.downgrade', $choice['limit'], [
                    'limit' => $format->number($choice['limit']),
                    'date' => $format->date($choice['downgrade']->enforce_at),
                ]),
                'url' => route('billing.published-websites.edit'),
                'action' => __('billing.banner.downgrade_action'),
            ];
        }

        $summary = $this->subscriptions->summaryFor($workspace);

        return match ($summary->status) {
            SubscriptionStatus::PastDue->value => [
                'message' => __('billing.banner.past_due'),
                'url' => route('billing.index'),
                'action' => __('billing.banner.open_billing'),
            ],
            SubscriptionStatus::Grace->value => [
                'message' => __('billing.banner.grace', ['plan' => $summary->planName, 'date' => $summary->endsAt !== null ? $format->date($summary->endsAt) : '']),
                'url' => route('billing.plans.index'),
                'action' => __('billing.banner.renew'),
            ],
            default => null,
        };
    }

    /**
     * The first public plan, in comparison order, that offers more of the entitlement.
     */
    private function betterPlan(string $current, string $entitlement, bool $isLimit, ?int $limit): ?Plan
    {
        foreach ($this->catalog->publicPlans() as $plan) {
            if ($plan->key === $current || $plan->prices->where('active', true)->isEmpty()) {
                continue;
            }

            $definition = $this->catalog->definition($plan->key);

            if ($isLimit) {
                $offered = array_key_exists($entitlement, $definition['limits']) ? $definition['limits'][$entitlement] : 0;

                if ($offered === null || ($limit !== null && $offered > $limit)) {
                    return $plan;
                }

                continue;
            }

            if (($definition['features'][$entitlement] ?? false) === true) {
                return $plan;
            }
        }

        return null;
    }
}
