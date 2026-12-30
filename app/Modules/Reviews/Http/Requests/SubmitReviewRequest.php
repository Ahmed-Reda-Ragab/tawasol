<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What a client writes on their link. Agreeing to the publication is required: without it
 * there is nothing the owner could do with the review.
 */
class SubmitReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:10', 'max:1000'],
            'display_name' => ['required', 'string', 'max:80'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating' => __('reviews.form.rating'),
            'body' => __('reviews.form.body'),
            'display_name' => __('reviews.form.name'),
            'consent' => __('reviews.form.consent_name'),
        ];
    }
}
