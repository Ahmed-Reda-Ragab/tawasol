<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\DTOs\VisitCounts;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\Contracts\FollowUps;
use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Notifications\Contracts\ChannelStatus;
use App\Modules\Sites\Contracts\OnboardingStatus;
use App\Modules\Sites\Contracts\WebsiteList;
use App\Modules\Sites\DTOs\OnboardingState;
use App\Modules\Sites\DTOs\WebsiteCard;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

/**
 * The owner's home screen (P3-12), mobile first: the new leads, this week's visits and
 * leads, the follow-ups due, each website's week, and a getting-started checklist that
 * also offers the onboarding wizard (P2-12) while it is pending.
 *
 * Every figure comes from another module's contract; a week is the last 7 UTC days, today
 * included, like site analytics. Appointments (P3-15) add their card beside the follow-ups.
 */
class DashboardController extends Controller
{
    private const int WEEK_DAYS = 7;

    private const int SHARED_LOOKBACK_DAYS = 30;

    public function __construct(
        private readonly SiteVisits $visits,
        private readonly LeadInsights $leads,
        private readonly WebsiteList $websites,
    ) {}

    public function __invoke(CurrentWorkspace $current, OnboardingStatus $onboarding, FollowUps $followUps, ProductEvents $events, ChannelStatus $channels, ServiceCatalog $services): View
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $weekStart = $today->subDays(self::WEEK_DAYS - 1);
        $websites = $this->websites->all();
        $pendingWizard = $onboarding->pending();

        $dailyVisits = $this->visits->daily($weekStart, $today);
        $visitsByWebsite = $this->visits->byWebsite($weekStart, $today);
        $leadsByWebsite = $this->leads->byWebsite($weekStart, $today);

        $websiteNames = [];

        foreach ($websites as $website) {
            $websiteNames[$website->id] = $website->name;
        }

        return view('dashboard.index', [
            'workspace' => $current->require(),
            'onboarding' => $pendingWizard,
            'checklist' => $this->checklist($websites, $pendingWizard, $events, $channels, $services, $today),
            'newLeadsCount' => $this->leads->newCount(),
            'newLeads' => $this->leads->latestNew(),
            'websiteNames' => $websiteNames,
            'weekVisits' => array_reduce($dailyVisits, static fn (VisitCounts $total, VisitCounts $day): VisitCounts => $total->plus($day), new VisitCounts),
            'weekLeads' => array_sum($this->leads->daily($weekStart, $today)),
            'dailyVisits' => $dailyVisits,
            'followUps' => $followUps->due(),
            'followUpsCount' => $followUps->dueCount(),
            'websites' => array_map(static fn (WebsiteCard $website): array => [
                'website' => $website,
                'visits' => ($visitsByWebsite[$website->id] ?? new VisitCounts)->visits,
                'leads' => $leadsByWebsite[$website->id] ?? 0,
            ], $websites),
        ]);
    }

    /**
     * The four first steps, in order, each done when real data says so, with where to do it.
     * While the onboarding wizard is pending, publishing goes through it.
     *
     * @param  list<WebsiteCard>  $websites
     * @return list<array{key: string, done: bool, url: string}>
     */
    private function checklist(array $websites, ?OnboardingState $pendingWizard, ProductEvents $events, ChannelStatus $channels, ServiceCatalog $services, CarbonImmutable $today): array
    {
        $first = $websites[0] ?? null;
        $live = array_values(array_filter($websites, static fn (WebsiteCard $website): bool => $website->isLive))[0] ?? null;

        $publishUrl = match (true) {
            $pendingWizard !== null => route('onboarding.index'),
            $first !== null => route('websites.show', $first->id),
            default => route('websites.create'),
        };

        return [
            ['key' => 'publish', 'done' => $live !== null, 'url' => $publishUrl],
            [
                'key' => 'share',
                'done' => $this->hasShared($events, $today),
                'url' => $live !== null ? route('websites.show', $live->id).'#share-kit' : $publishUrl,
            ],
            ['key' => 'telegram', 'done' => $channels->hasTelegram(), 'url' => route('settings.notifications')],
            ['key' => 'services', 'done' => $services->active(Locale::current(), null, 1) !== [], 'url' => route('services.index')],
        ];
    }

    /**
     * The owner used the share kit, finished the wizard's share step, or the website has had
     * visitors lately (the address reached someone). Copying the address in the share kit
     * happens in the browser only, so visits stand in for it.
     */
    private function hasShared(ProductEvents $events, CarbonImmutable $today): bool
    {
        if ($events->hasRecorded([ProductEvents::SHARE_KIT_USED, ProductEvents::ONBOARDING_COMPLETED])) {
            return true;
        }

        return $this->visits->byWebsite($today->subDays(self::SHARED_LOOKBACK_DAYS - 1), $today) !== [];
    }
}
