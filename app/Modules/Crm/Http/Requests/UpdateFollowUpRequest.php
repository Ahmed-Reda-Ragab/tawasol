<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\FollowUpPick;
use App\Modules\Crm\Services\OwnerTimezone;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lead's follow-up (P3-05): pick, one of FollowUpPick, and for a custom one, at, a
 * day and time (YYYY-MM-DDTHH:MM, as a datetime-local input sends it) in the owner's
 * time zone, later than now and within two years.
 */
class UpdateFollowUpRequest extends FormRequest
{
    private const string FORMAT = 'Y-m-d\TH:i';

    /**
     * Authorization is the policy check in LeadFollowUpController.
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
            'pick' => ['required', 'string', Rule::enum(FollowUpPick::class)],
            'at' => ['exclude_unless:pick,'.FollowUpPick::Custom->value, 'bail', 'required', 'string', 'date_format:'.self::FORMAT, function (string $attribute, mixed $value, Closure $fail): void {
                $at = $this->moment(is_string($value) ? $value : '');

                if ($at === null || $at->isPast() || $at->greaterThan(now()->addYears(2))) {
                    $fail(__('crm.follow_up.custom_invalid'));
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pick' => __('crm.follow_up.pick'),
            'at' => __('crm.follow_up.custom'),
        ];
    }

    /**
     * The follow-up the owner chose, in UTC.
     */
    public function followUpAt(): CarbonImmutable
    {
        $pick = FollowUpPick::from($this->string('pick')->toString());
        $at = $this->validated('at');

        return $pick->at(
            CarbonImmutable::now($this->timezone()),
            is_string($at) ? $this->moment($at) : null,
        ) ?? CarbonImmutable::now();
    }

    private function moment(string $value): ?CarbonImmutable
    {
        try {
            $moment = CarbonImmutable::createFromFormat('!'.self::FORMAT, $value, $this->timezone());
        } catch (InvalidFormatException) {
            return null;
        }

        return $moment instanceof CarbonImmutable && $moment->format(self::FORMAT) === $value ? $moment : null;
    }

    private function timezone(): string
    {
        return app(OwnerTimezone::class)->current();
    }
}
