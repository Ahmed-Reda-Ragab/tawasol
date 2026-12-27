<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;

/**
 * The owner's home screen. Until websites and leads exist (Phase 1) it
 * greets the owner and says what will appear here.
 */
class DashboardController extends Controller
{
    public function __invoke(CurrentWorkspace $current): View
    {
        return view('dashboard.index', [
            'workspace' => $current->require(),
        ]);
    }
}
