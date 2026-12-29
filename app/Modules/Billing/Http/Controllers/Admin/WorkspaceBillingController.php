<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Subscriptions;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\View;

/**
 * One workspace's billing for staff (S16-08): its plan now, every subscription it had and
 * every payment, and the forms to grant or extend a plan, start a trial and confirm a
 * pending manual payment, each with a reason for the audit log.
 */
class WorkspaceBillingController extends Controller
{
    public function show(string $workspace, WorkspaceResolver $workspaces, CurrentWorkspace $current, Subscriptions $subscriptions, PlanCatalog $catalog, WorkspaceOwners $owners): View
    {
        $context = $workspaces->find($workspace) ?? abort(404);

        return $current->runAs($context, static fn (WorkspaceContext $context): View => view('admin.billing.show', [
            'workspace' => $context,
            'owner' => $owners->ownerOf($context->id),
            'summary' => $subscriptions->summaryFor($context),
            'subscriptions' => Subscription::query()->with('plan')->latest()->latest('id')->get(),
            'payments' => Payment::query()->with(['plan', 'confirmer'])->latest()->get(),
            'plans' => $catalog->plans()->filter(static fn ($plan): bool => $catalog->exists($plan->key))->values(),
            'trialPlan' => $catalog->name((string) config('billing.trial.plan', 'pro')),
            'trialDays' => (int) config('billing.trial.days', 14),
            'format' => LocalizedFormatter::current(),
        ]));
    }
}
