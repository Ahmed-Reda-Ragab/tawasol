<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\GrantPlan;
use App\Modules\Billing\Http\Requests\GrantPlanRequest;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Staff grant or extend a workspace's plan by a number of months (S16-08), with a reason.
 */
class PlanGrantController extends Controller
{
    public function store(GrantPlanRequest $request, string $workspace, WorkspaceResolver $workspaces, CurrentWorkspace $current, GrantPlan $grant, PlanCatalog $catalog): RedirectResponse
    {
        $context = $workspaces->find($workspace) ?? abort(404);

        /** @var User $staff */
        $staff = $request->user();
        $plan = $request->plan();

        $current->runAs($context, static fn () => $grant->handle($staff, $plan, $request->months(), $request->reason()));

        return to_route('admin.billing.workspaces.show', $context->id)->with('status', __('billing.admin.granted', [
            'plan' => $catalog->name($plan->key),
            'months' => trans_choice('billing.months', $request->months()),
        ]));
    }
}
