<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\Plan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The plan, currency and period the owner checks out on the plans page (S16-07).
 */
class StartCheckoutRequest extends FormRequest
{
    /**
     * Any member of the workspace may pay for its plan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::exists('plans', 'key')->where('is_public', true)],
            'currency' => ['required', 'string', Rule::in((array) config('billing.currencies', []))],
            'period' => ['required', 'integer', Rule::in((array) config('billing.periods', []))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan' => __('billing.validation.plan'),
            'currency' => __('billing.validation.currency'),
            'period' => __('billing.validation.period'),
        ];
    }

    public function plan(): Plan
    {
        return Plan::query()->where('key', $this->string('plan')->toString())->firstOrFail();
    }

    public function currency(): string
    {
        return $this->string('currency')->toString();
    }

    public function months(): int
    {
        return $this->integer('period');
    }
}
