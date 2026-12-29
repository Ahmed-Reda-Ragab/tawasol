<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Actions\RecordFeedback;
use App\Modules\Platform\Http\Requests\StoreFeedbackRequest;
use App\Modules\Platform\Models\Feedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The feedback button of every dashboard page (P2-16, partials/app/feedback). The dialog
 * posts here with fetch and gets JSON (201, or 422 with errors); without JavaScript the
 * form posts normally and comes back to the page with a message. Rate limited per user
 * (throttle:feedback, config beta.feedback_per_hour).
 */
class FeedbackController extends Controller
{
    public function store(StoreFeedbackRequest $request, RecordFeedback $record): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Feedback::class);

        /** @var User $user */
        $user = $request->user();

        $record->handle($user, $request->category(), $request->message(), $request->page(), Locale::current());

        if ($request->expectsJson()) {
            return response()->json(['message' => __('beta.feedback.sent')], 201);
        }

        return back(fallback: route('dashboard'))->with('status', __('beta.feedback.sent'));
    }
}
