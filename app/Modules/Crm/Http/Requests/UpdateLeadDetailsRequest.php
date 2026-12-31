<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\LeadPriority;
use App\Modules\Crm\Enums\LeadSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lead's priority and source, from its page (S24).
 */
class UpdateLeadDetailsRequest extends FormRequest
{
    /**
     * Authorization is the policy check in LeadDetailsController.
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
            'priority' => ['required', 'string', Rule::enum(LeadPriority::class)],
            'source' => ['required', 'string', Rule::enum(LeadSource::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'priority' => __('crm.details.priority'),
            'source' => __('crm.details.source'),
        ];
    }

    public function priority(): LeadPriority
    {
        return LeadPriority::from($this->string('priority')->toString());
    }

    public function source(): LeadSource
    {
        return LeadSource::from($this->string('source')->toString());
    }
}
