<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\StartTrial;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Http\Requests\AdminBillingReasonRequest;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Staff start a workspace's free trial (S16-08), even a second one, with a reason.
 */
class TrialController extends Controller
{
    public function store(AdminBillingReasonRequest $request, string $workspace, WorkspaceResolver $workspaces, CurrentWorkspace $current, StartTrial $trial): RedirectResponse
    {
        $context = $workspaces->find($workspace) ?? abort(404);

        /** @var User $staff */
        $staff = $request->user();

        try {
            $current->runAs($context, static fn () => $trial->byStaff($staff, $request->reason()));
        } catch (BillingActionRefused $refused) {
            return to_route('admin.billing.workspaces.show', $context->id)->with('error', $refused->message());
        }

        return to_route('admin.billing.workspaces.show', $context->id)->with('status', __('billing.admin.trial_started'));
    }
}
