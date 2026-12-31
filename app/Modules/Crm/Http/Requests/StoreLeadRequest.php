<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\CrmNote;
use App\Support\Phone\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lead added by hand (P3-06): the person's name, a phone or an email (one is
 * required), optionally one of the active services, how they came, a first note
 * and a status other than New.
 */
class StoreLeadRequest extends FormRequest
{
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
        $serviceIds = array_map(
            static fn (ServiceCard $service): string => $service->id,
            app(ServiceCatalog::class)->active(Locale::current()),
        );

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:50', static function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::toE164(is_string($value) ? $value : null, (string) config('crm.phone_region')) === null) {
                    $fail(__('crm.manual.phone_invalid'));
                }
            }],
            'email' => ['nullable', 'required_without:phone', 'string', 'email:rfc', 'max:255'],
            'service' => ['nullable', 'string', Rule::in($serviceIds)],
            'note' => ['nullable', 'string', 'max:'.CrmNote::BODY_MAX_LENGTH],
            'status' => ['nullable', 'string', Rule::enum(LeadStatus::class)],
            'source' => ['nullable', 'string', Rule::enum(LeadSource::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('crm.manual.name'),
            'phone' => __('crm.manual.phone'),
            'email' => __('crm.manual.email'),
            'service' => __('crm.manual.service'),
            'note' => __('crm.manual.note'),
            'status' => __('crm.manual.status'),
            'source' => __('crm.details.source'),
        ];
    }

    public function text(string $key): ?string
    {
        $value = $this->validated($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function source(): LeadSource
    {
        return LeadSource::tryFrom((string) $this->validated('source')) ?? LeadSource::Manual;
    }

    public function status(): LeadStatus
    {
        return LeadStatus::tryFrom((string) $this->validated('status')) ?? LeadStatus::New;
    }
}
