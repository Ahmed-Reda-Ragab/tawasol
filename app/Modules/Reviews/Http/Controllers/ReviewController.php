<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Actions\PublishReview;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The reviews clients have sent, for the owner to publish or hide.
 */
class ReviewController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(WebsiteDirectory $websites): View
    {
        Gate::authorize('viewAny', Review::class);

        $reviews = Review::query()->whereNotNull('submitted_at')->latest('submitted_at')->latest('id')->paginate(self::PER_PAGE);

        return view('reviews.index', [
            'reviews' => $reviews,
            'websiteNames' => $websites->names(array_values($reviews->pluck('website_id')->all())),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(Request $request, Review $review, PublishReview $publish): RedirectResponse
    {
        Gate::authorize('update', $review);

        $show = $request->validate(['published' => ['required', 'boolean']])['published'];
        $publish->handle($review, (bool) $show);

        return back()->with('status', __($show ? 'reviews.owner.published' : 'reviews.owner.hidden'));
    }
}
