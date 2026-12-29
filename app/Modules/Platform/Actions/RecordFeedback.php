<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Platform\Enums\FeedbackCategory;
use App\Modules\Platform\Models\Feedback;

/**
 * Stores what an owner sent with the feedback button (P2-16) in their current workspace,
 * with the page they were on and the dashboard language, for staff in /admin/feedback.
 */
final class RecordFeedback
{
    public function handle(User $user, FeedbackCategory $category, string $message, ?string $url, Locale $locale): Feedback
    {
        return Feedback::query()->create([
            'user_id' => $user->getKey(),
            'category' => $category,
            'message' => $message,
            'url' => $url,
            'locale' => $locale->value,
        ]);
    }
}
