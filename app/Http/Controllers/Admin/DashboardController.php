<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;

/**
 * Admin overview: a few platform-wide counts for staff.
 */
class DashboardController extends Controller
{
    public function __invoke(WorkspaceDirectory $workspaces): View
    {
        return view('admin.dashboard', [
            'format' => LocalizedFormatter::current(),
            'stats' => [
                'users' => User::query()->count(),
                'users_this_week' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
                'users_verified' => User::query()->whereNotNull('email_verified_at')->count(),
                'workspaces' => $workspaces->count(),
            ],
        ]);
    }
}
