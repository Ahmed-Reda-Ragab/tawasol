<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\Plan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Staff grant or extend a plan by a number of months (S16-08), with a reason.
 */
class GrantPlanRequest extends AdminBillingReasonRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'plan' => ['required', 'string', Rule::exists('plans', 'key')],
            'months' => ['required', 'integer', 'min:1', 'max:36'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'plan' => __('billing.validation.plan'),
            'months' => __('billing.validation.months'),
        ];
    }

    public function plan(): Plan
    {
        return Plan::query()->where('key', $this->string('plan')->toString())->firstOrFail();
    }

    public function months(): int
    {
        return $this->integer('months');
    }
}
