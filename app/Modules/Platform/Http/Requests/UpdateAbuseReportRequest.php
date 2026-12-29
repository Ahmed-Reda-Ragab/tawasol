<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Enums\AbuseReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * A report's new review status (P1-21).
 */
class UpdateAbuseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(AbuseReportStatus::class)],
        ];
    }

    public function status(): AbuseReportStatus
    {
        return AbuseReportStatus::from($this->string('status')->toString());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('admin.abuse_reports.status'),
        ];
    }
}
