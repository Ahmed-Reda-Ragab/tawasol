<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Enums\BetaMode;
use App\Modules\Platform\Enums\WaitlistStatus;
use App\Modules\Platform\Models\WaitlistEntry;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The beta waitlist (P2-16), for staff: people still waiting first by default, oldest
 * first so the queue is served in order, each with the button that invites them.
 */
class WaitlistController extends Controller
{
    public const string ALL = 'all';

    public function index(Request $request): View
    {
        $filter = $request->string('status')->toString();
        $status = $filter === self::ALL ? null : (WaitlistStatus::tryFrom($filter) ?? WaitlistStatus::Waiting);

        $entries = WaitlistEntry::query()
            ->with(['invite', 'approver'])
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status', $status))
            ->oldest()
            ->oldest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.waitlist.index', [
            'entries' => $entries,
            'filter' => $status->value ?? self::ALL,
            'counts' => $this->counts(),
            'statuses' => WaitlistStatus::options(),
            'mode' => BetaMode::configured(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    /**
     * How many entries have each status, and in all, for the filter tabs.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $totals = WaitlistEntry::query()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $counts = [];

        foreach (WaitlistStatus::cases() as $case) {
            $counts[$case->value] = (int) ($totals[$case->value] ?? 0);
        }

        $counts[self::ALL] = array_sum($counts);

        return $counts;
    }
}
