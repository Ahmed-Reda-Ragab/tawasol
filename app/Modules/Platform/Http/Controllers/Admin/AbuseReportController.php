<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Actions\ChangeAbuseReportStatus;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Http\Requests\UpdateAbuseReportRequest;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The abuse report queue (P1-21): open reports first by default, newest first, with a
 * status change per report and a link to the website, where staff can suspend it.
 */
class AbuseReportController extends Controller
{
    public const string ALL = 'all';

    public function index(Request $request, WebsiteModeration $websites): View
    {
        $filter = $request->string('status')->toString();
        $status = $filter === self::ALL ? null : (AbuseReportStatus::tryFrom($filter) ?? AbuseReportStatus::Open);

        $reports = AbuseReport::query()
            ->with('reviewer')
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.abuse-reports.index', [
            'reports' => $reports,
            'addresses' => $reports->pluck('website_slug')->unique()->mapWithKeys(static fn (string $slug): array => [$slug => $websites->address($slug)]),
            'filter' => $status->value ?? self::ALL,
            'counts' => $this->counts(),
            'statuses' => AbuseReportStatus::options(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(UpdateAbuseReportRequest $request, AbuseReport $abuseReport, ChangeAbuseReportStatus $change): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();

        $change->handle($abuseReport, $request->status(), $staff);

        return back(fallback: route('admin.abuse-reports.index'))->with('status', __('admin.abuse_reports.updated'));
    }

    /**
     * How many reports have each status, and in all, for the filter tabs.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $totals = AbuseReport::query()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $counts = [];

        foreach (AbuseReportStatus::cases() as $case) {
            $counts[$case->value] = (int) ($totals[$case->value] ?? 0);
        }

        $counts[self::ALL] = array_sum($counts);

        return $counts;
    }
}
