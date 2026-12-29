<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Enums\FeedbackCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The feedback dialog (P2-16): feedback[category], feedback[message], and feedback[url], the
 * page it was sent from, which the dialog fills in itself. The fields are nested and their
 * errors go to their own bag, so a failed send without JavaScript never fills or flags a
 * field of the page's own form. Authorization is the policy check in FeedbackController.
 */
class StoreFeedbackRequest extends FormRequest
{
    public const int MAX_LENGTH = 2000;

    /**
     * @var string
     */
    protected $errorBag = 'feedback';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'feedback' => ['required', 'array'],
            'feedback.category' => ['required', Rule::enum(FeedbackCategory::class)],
            'feedback.message' => ['required', 'string', 'min:3', 'max:'.self::MAX_LENGTH],
            'feedback.url' => ['nullable', 'string', 'max:2048'],
        ];
    }

    public function category(): FeedbackCategory
    {
        return FeedbackCategory::from($this->string('feedback.category')->toString());
    }

    public function message(): string
    {
        return trim($this->string('feedback.message')->toString());
    }

    /**
     * The page it was sent from when that is a page of this app; anything else is dropped.
     */
    public function page(): ?string
    {
        $url = trim($this->string('feedback.url')->toString());
        $app = rtrim(url('/'), '/');

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url === $app || str_starts_with($url, $app.'/') || str_starts_with($url, $app.'?') ? $url : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'feedback.category' => __('beta.feedback.category'),
            'feedback.message' => __('beta.feedback.message'),
        ];
    }
}
