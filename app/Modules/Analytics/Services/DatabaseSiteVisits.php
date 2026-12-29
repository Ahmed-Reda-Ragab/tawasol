<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\DTOs\VisitCounts;
use App\Modules\Analytics\Models\SiteDailyStat;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Counts public page views into site_daily_stats (P3-11).
 *
 * The request only runs the filter and registers a deferred callback; the rest happens
 * after the response has been sent (Laravel's defer, in the terminate phase), so the page
 * is never slower:
 *
 * 1. the visitor is recognised for the day by an HMAC of the website, IP and user agent,
 *    keyed with a random salt made for that day; the hash is a cache key that expires at
 *    the end of the day, and neither it nor the salt is ever written to the database;
 * 2. one upsert adds the view (and the visitor, the first time that day) to the row of the
 *    website, day, page and language.
 *
 * Writing at once, after the response, is the simplest option that stays correct: there is
 * no list of cache keys to flush on a schedule, no counts lost when the cache is cleared,
 * and no job per view (with the database queue, a job is itself a write). A count is lost
 * only if the process dies right after answering.
 */
final class DatabaseSiteVisits implements SiteVisits
{
    private const string SALT_KEY = 'site-visits:salt:';

    private const string SEEN_KEY = 'site-visits:seen:';

    /**
     * @var list<string>
     */
    private const array ROW_KEY = ['website_id', 'date', 'page_key', 'locale'];

    public function __construct(
        private readonly VisitorFilter $filter,
        private readonly CacheFactory $cache,
        private readonly LoggerInterface $log,
    ) {}

    public function record(Request $request, string $workspaceId, string $websiteId, string $pageKey, Locale $locale): void
    {
        if (! $this->filter->counts($request)) {
            return;
        }

        $visitor = (string) $request->ip()."\n".(string) $request->userAgent();
        $day = CarbonImmutable::now('UTC')->startOfDay();

        defer(fn () => $this->write($workspaceId, $websiteId, $pageKey, $locale->value, $visitor, $day));
    }

    public function daily(CarbonImmutable $from, CarbonImmutable $to, ?string $websiteId = null): array
    {
        $rows = SiteDailyStat::query()
            ->when($websiteId !== null, static fn ($query) => $query->where('website_id', $websiteId))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->select('date')
            ->selectRaw('sum(visits) as visits, sum(unique_visitors) as unique_visitors')
            ->groupBy('date')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[substr((string) $row->date, 0, 10)] = new VisitCounts((int) $row->visits, (int) $row->unique_visitors);
        }

        $days = [];

        foreach (CarbonPeriod::create($from->startOfDay(), $to->startOfDay()) as $date) {
            $key = $date->toDateString();
            $days[$key] = $counts[$key] ?? new VisitCounts;
        }

        return $days;
    }

    public function byWebsite(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = SiteDailyStat::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->select('website_id')
            ->selectRaw('sum(visits) as visits, sum(unique_visitors) as unique_visitors')
            ->groupBy('website_id')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->website_id] = new VisitCounts((int) $row->visits, (int) $row->unique_visitors);
        }

        return $counts;
    }

    /**
     * Adds the view to its row: an insert the first time, an increment afterwards, in one
     * statement that SQLite (ON CONFLICT) and MySQL (ON DUPLICATE KEY) both run.
     */
    private function write(string $workspaceId, string $websiteId, string $pageKey, string $locale, string $visitor, CarbonImmutable $day): void
    {
        try {
            $isNewVisitor = $this->firstViewToday($websiteId, $visitor, $day) ? 1 : 0;
            $query = SiteDailyStat::withoutWorkspaceScope();
            $grammar = $query->getQuery()->getGrammar();
            $table = $query->getModel()->getTable();

            $query->upsert([[
                'workspace_id' => $workspaceId,
                'website_id' => $websiteId,
                'date' => $day->toDateString(),
                'page_key' => Str::limit($pageKey, 40, ''),
                'locale' => $locale,
                'visits' => 1,
                'unique_visitors' => $isNewVisitor,
            ]], self::ROW_KEY, [
                'visits' => new Expression($grammar->wrap($table.'.visits').' + 1'),
                'unique_visitors' => new Expression($grammar->wrap($table.'.unique_visitors').' + '.$isNewVisitor),
            ]);
        } catch (Throwable $exception) {
            $this->log->warning('Site visit not counted.', [
                'website_id' => $websiteId,
                'exception' => $exception::class,
                'error' => Str::limit($exception->getMessage(), 300),
            ]);
        }
    }

    /**
     * Whether this is the visitor's first view of the website today. The day's salt is
     * made once (add() is atomic) and kept a little longer than the day it serves.
     */
    private function firstViewToday(string $websiteId, string $visitor, CarbonImmutable $day): bool
    {
        $store = $this->cache->store();
        $endOfDay = $day->endOfDay();

        $store->add(self::SALT_KEY.$day->toDateString(), Str::random(40), $endOfDay->addHour());
        $salt = (string) $store->get(self::SALT_KEY.$day->toDateString());

        return $store->add(self::SEEN_KEY.hash_hmac('sha256', $websiteId."\n".$visitor, $salt), true, $endOfDay);
    }
}
