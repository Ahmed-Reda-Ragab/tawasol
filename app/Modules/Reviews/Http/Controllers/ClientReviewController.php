<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Actions\DeleteReview;
use App\Modules\Reviews\Actions\RequestReview;
use App\Modules\Reviews\Actions\SubmitReview;
use App\Modules\Reviews\Http\Requests\SubmitReviewRequest;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewMessages;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * The client's own page, behind the secret link: they write the review once, and can come back
 * to the same link to read it or delete it. An unknown link is a 404.
 */
class ClientReviewController extends Controller
{
    public function show(string $token, ReviewMessages $messages, CurrentWorkspace $current, WorkspaceResolver $workspaces): Response
    {
        $review = $this->find($token);
        $workspace = $workspaces->find($review->workspace_id) ?? abort(404);

        return response()
            ->view('reviews.write', [
                'review' => $review,
                'token' => $token,
                'business' => $current->runAs($workspace, static fn (): string => $messages->business($review)),
            ])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(SubmitReviewRequest $request, string $token, SubmitReview $submit): RedirectResponse
    {
        $saved = $submit->handle(
            $this->find($token),
            $request->integer('rating'),
            trim($request->string('body')->toString()),
            trim($request->string('display_name')->toString()),
        );

        return to_route('review.show', $token)->with($saved ? ['status' => __('reviews.client.thanks')] : []);
    }

    public function destroy(string $token, DeleteReview $delete): View
    {
        $review = $this->find($token);
        abort_unless($review->isSubmitted(), 404);
        $delete->handle($review);

        return view('reviews.deleted');
    }

    private function find(string $token): Review
    {
        return Review::withoutWorkspaceScope()->where('token_hash', RequestReview::hash($token))->firstOrFail();
    }
}
