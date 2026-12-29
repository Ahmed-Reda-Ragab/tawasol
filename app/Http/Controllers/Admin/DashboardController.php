<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Contracts\DeliveryHealth;
use App\Modules\Platform\Contracts\ModerationQueue;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\DTOs\WebsiteOverview;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Queue\Failed\CountableFailedJobProvider;
use Illuminate\Queue\Failed\FailedJobProviderInterface;

/**
 * Admin overview: a few platform-wide counts for staff, what is failing (queued jobs
 * and owner alerts, P1-20) and what waits for moderation (P1-21).
 */
class DashboardController extends Controller
{
    /**
     * Alerts that failed for good within this many days count as recent.
     */
    public const int RECENT_DAYS = 7;

    public function __invoke(
        WorkspaceDirectory $workspaces,
        DeliveryHealth $deliveries,
        FailedJobProviderInterface $failedJobs,
        ModerationQueue $moderation,
        WebsiteModeration $websites,
    ): View {
        return view('admin.dashboard', [
            'format' => LocalizedFormatter::current(),
            'stats' => [
                'users' => User::query()->count(),
                'users_this_week' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
                'users_verified' => User::query()->whereNotNull('email_verified_at')->count(),
                'workspaces' => $workspaces->count(),
            ],
            'health' => [
                'failed_jobs' => $failedJobs instanceof CountableFailedJobProvider ? $failedJobs->count() : count($failedJobs->all()),
                'failed_alerts' => $deliveries->failedSince(now()->subDays(self::RECENT_DAYS)),
            ],
            'moderation' => [
                'open_reports' => [
                    'count' => $moderation->openReports(),
                    'url' => route('admin.abuse-reports.index'),
                ],
                'suspended_websites' => [
                    'count' => $websites->countWithStatus(WebsiteOverview::SUSPENDED),
                    'url' => route('admin.websites.index', ['status' => WebsiteOverview::SUSPENDED]),
                ],
            ],
        ]);
    }
}
