<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Actions\RequestReview;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewInvitations;
use App\Modules\Reviews\Services\ReviewMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

/**
 * "Ask for a review" on a won lead's page: emails the client their link, or shows it once so
 * the owner can send it on WhatsApp.
 */
class ReviewRequestController extends Controller
{
    public const string LINK = 'review_link';

    public const string WHATSAPP = 'review_whatsapp';

    public function store(Request $request, string $lead, ReviewInvitations $invitations, RequestReview $ask, ReviewMessages $messages): RedirectResponse
    {
        Gate::authorize('viewAny', Review::class);

        $summary = $invitations->lead($lead) ?? abort(404);
        $byEmail = $request->input('channel') === 'email';
        $back = to_route('leads.show', $lead)->withFragment('review');

        if ($byEmail && filter_var($summary->email, FILTER_VALIDATE_EMAIL) === false) {
            return $back->with('error', __('reviews.owner.no_email'));
        }

        $token = $ask->handle($summary);

        if ($token === null) {
            return $back->with('error', __('reviews.owner.cannot_ask'));
        }

        $review = Review::query()->where('lead_id', $summary->id)->sole();

        if ($byEmail) {
            Mail::to((string) $summary->email)->queue($messages->mail($summary, $review, $token));

            return $back->with('status', __('reviews.owner.emailed'));
        }

        return $back->with([
            'status' => __('reviews.owner.link_ready'),
            self::LINK => $messages->link($review, $token),
            self::WHATSAPP => $messages->whatsapp($summary, $review, $token),
        ]);
    }
}
