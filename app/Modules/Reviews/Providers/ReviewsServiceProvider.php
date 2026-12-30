<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Providers;

use App\Modules\Reviews\Contracts\PublishedReviews;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\EloquentPublishedReviews;
use App\Modules\Reviews\Services\ReviewInvitations;
use App\Modules\Reviews\Services\ReviewsWorkspaceExport;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Reviews module: what clients say after the work, by invitation from a won lead.
 */
class ReviewsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PublishedReviews::class, EloquentPublishedReviews::class);
        $this->app->tag([ReviewsWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    /**
     * The review card on the lead's page and the count on the CRM's tabs, which the Crm module draws.
     */
    public function boot(): void
    {
        ViewFactory::composer('leads.partials.review', static function (View $view): void {
            $invitations = app(ReviewInvitations::class);
            $lead = $invitations->lead($view->getData()['lead']->id);
            $review = $lead === null ? null : Review::query()->where('lead_id', $lead->id)->first();

            $view->with([
                'review' => $review,
                'canAskForReview' => $lead !== null && $invitations->canAsk($lead, $review),
                'clientHasEmail' => filter_var($lead?->email, FILTER_VALIDATE_EMAIL) !== false,
            ]);
        });

        ViewFactory::composer('leads.partials.crm-nav', static function (View $view): void {
            $view->with('waitingReviewsCount', app(CurrentWorkspace::class)->has()
                ? Review::query()->whereNotNull('submitted_at')->whereNull('decided_at')->count()
                : 0);
        });
    }
}
