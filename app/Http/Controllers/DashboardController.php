<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Sites\Contracts\OnboardingStatus;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;

/**
 * The owner's home screen. It greets the owner and, while the workspace has no website
 * of its own yet, offers the onboarding wizard (P2-12) or the step to continue from.
 */
class DashboardController extends Controller
{
    public function __invoke(CurrentWorkspace $current, OnboardingStatus $onboarding): View
    {
        return view('dashboard.index', [
            'workspace' => $current->require(),
            'onboarding' => $onboarding->pending(),
        ]);
    }
}
