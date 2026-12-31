<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\LostReason;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use NumberFormatter;

/**
 * A lead's status change, from the lead's page, the pipeline board's "Move to"
 * control or its drag and drop (plan §6.4). Moving to Won may give the value
 * (an amount in the workspace currency) and moving to Lost a ready
 * reason, the owner's own words, or both; all are optional, and ignored for any other status.
 */
class UpdateLeadRequest extends FormRequest
{
    public const int LOST_REASON_MAX_LENGTH = 500;

    public const string VALUE_MAX = '999999999.99';

    private const array WESTERN_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '٬' => ',',
    ];

    /**
     * Authorization is the policy check in LeadController.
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
            'status' => ['required', 'string', Rule::enum(LeadStatus::class)],
            'value' => ['exclude_unless:status,'.LeadStatus::Won->value, 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::VALUE_MAX],
            'lost_reason_code' => ['exclude_unless:status,'.LeadStatus::Lost->value, 'nullable', 'string', Rule::enum(LostReason::class)],
            'lost_reason' => ['exclude_unless:status,'.LeadStatus::Lost->value, 'nullable', 'string', 'max:'.self::LOST_REASON_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('crm.show.status_field'),
            'value' => __('crm.outcome.value'),
            'lost_reason_code' => __('crm.outcome.reason'),
            'lost_reason' => __('crm.outcome.reason_details'),
        ];
    }

    public function status(): LeadStatus
    {
        return LeadStatus::from($this->string('status')->toString());
    }

    public function lostReasonCode(): ?LostReason
    {
        return LostReason::tryFrom((string) $this->validated('lost_reason_code'));
    }

    public function lostReason(): ?string
    {
        $reason = $this->validated('lost_reason');

        return is_string($reason) ? $reason : null;
    }

    /**
     * The won value in minor units of the workspace currency (1500.5 EGP → 150050), or null without one.
     */
    public function valueInMinorUnits(): ?int
    {
        $value = $this->validated('value');

        if ($value === null || $value === '') {
            return null;
        }

        $currency = app(CurrentWorkspace::class)->require()->currency;
        $digits = (int) (new NumberFormatter('en@currency='.$currency, NumberFormatter::CURRENCY))->getAttribute(NumberFormatter::FRACTION_DIGITS);

        return (int) round((float) $value * (10 ** $digits));
    }

    /**
     * Owners may type the value with Arabic-Indic digits, the Arabic decimal
     * mark or thousands separators ("١٥٬٠٠٠", "15,000.50").
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('value');

        if (is_string($value)) {
            $western = strtr(trim($value), self::WESTERN_DIGITS);

            $this->merge(['value' => (string) preg_replace('/,(?=\d{3}(?:\D|$))|\s/u', '', $western)]);
        }
    }
}
