<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Contracts\Referrals;
use Illuminate\Http\Request;

/**
 * Records a referral as a product event, once per request a person made (VisitorFilter),
 * with no workspace, no user and nothing about the visitor.
 */
final class CookielessReferrals implements Referrals
{
    public function __construct(
        private readonly ProductEvents $events,
        private readonly VisitorFilter $filter,
    ) {}

    public function record(Request $request, string $source, ?string $site = null): void
    {
        if (! in_array($source, self::SOURCES, true) || ! $this->filter->counts($request)) {
            return;
        }

        $this->events->record(ProductEvents::REFERRAL_VISIT, array_filter([
            'source' => $source,
            'site' => $site,
            'locale' => app()->getLocale(),
        ], static fn (?string $value): bool => $value !== null));
    }
}
