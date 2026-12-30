<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Actions;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewInvitations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes the link a client writes their review on. Only its hash is stored, so asking again
 * makes a new link and the one before stops working.
 */
final class RequestReview
{
    private const int TOKEN_LENGTH = 40;

    public function __construct(private readonly ReviewInvitations $invitations) {}

    /**
     * The link's token, or null when this client cannot be asked (again).
     */
    public function handle(LeadSummary $lead): ?string
    {
        return DB::transaction(function () use ($lead): ?string {
            $review = Review::query()->where('lead_id', $lead->id)->lockForUpdate()->first();

            if (! $this->invitations->canAsk($lead, $review)) {
                return null;
            }

            $token = Str::random(self::TOKEN_LENGTH);
            $review ??= new Review(['lead_id' => $lead->id, 'website_id' => $this->invitations->websiteFor($lead), 'requests_count' => 0]);
            $review->fill([
                'token_hash' => self::hash($token),
                'locale' => (Locale::tryFrom((string) $lead->locale) ?? Locale::default())->value,
                'requests_count' => $review->requests_count + 1,
                'expires_at' => now()->addDays((int) config('reviews.link_days')),
            ])->save();

            return $token;
        });
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
