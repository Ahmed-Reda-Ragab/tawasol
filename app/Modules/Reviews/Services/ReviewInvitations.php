<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Services;

use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Contracts\WebsiteDirectory;

/**
 * Whether a lead's client can be asked for a review, and for which website. Reads in the
 * current workspace only.
 */
final class ReviewInvitations
{
    private const string WON = 'won';

    public function __construct(
        private readonly LeadReader $leads,
        private readonly WebsiteDirectory $websites,
    ) {}

    public function lead(string $leadId): ?LeadSummary
    {
        return $this->leads->summary($leadId);
    }

    /**
     * The website the review is about: the one the lead came from, else (a lead added by hand)
     * the owner's first website that may show reviews. Null when there is none.
     */
    public function websiteFor(LeadSummary $lead): ?string
    {
        $presets = $this->websites->presets();
        $open = array_filter($presets, fn (string $preset): bool => ! in_array($preset, (array) config('reviews.closed_presets'), true));

        if ($lead->websiteId !== null) {
            return isset($open[$lead->websiteId]) ? $lead->websiteId : null;
        }

        return array_key_first($open);
    }

    /**
     * The client agreed to work with the owner, a website can show the review, and the client
     * has neither answered nor been asked too often.
     */
    public function canAsk(LeadSummary $lead, ?Review $review): bool
    {
        return $lead->status === self::WON
            && $this->websiteFor($lead) !== null
            && ($review === null || (! $review->isSubmitted() && $review->requests_count < (int) config('reviews.max_requests')));
    }
}
