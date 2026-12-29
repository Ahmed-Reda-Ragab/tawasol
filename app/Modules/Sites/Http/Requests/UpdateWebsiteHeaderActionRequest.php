<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Enums\HeaderAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The header's main button (P1-45): header_action, one of HeaderAction.
 */
class UpdateWebsiteHeaderActionRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteHeaderActionController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            HeaderAction::SETTING => ['required', 'string', Rule::enum(HeaderAction::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            HeaderAction::SETTING => __('websites.header_action.field'),
        ];
    }

    public function action(): HeaderAction
    {
        return HeaderAction::from($this->string(HeaderAction::SETTING)->toString());
    }
}
