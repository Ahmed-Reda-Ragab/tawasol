<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveSectionRequest extends FormRequest
{
    /**
     * Authorization is the policy check in SectionPositionController.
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
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'direction' => __('editor.fields.direction'),
        ];
    }

    public function movesUp(): bool
    {
        return $this->string('direction')->toString() === 'up';
    }
}
