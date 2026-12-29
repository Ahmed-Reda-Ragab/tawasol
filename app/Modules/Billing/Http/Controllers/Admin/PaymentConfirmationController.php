<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\ConfirmManualPayment;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Http\Requests\AdminBillingReasonRequest;
use App\Modules\Billing\Models\Payment;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Staff mark a pending manual payment paid (S16-08), with a reason: the plan starts or is
 * extended, and the owner gets the receipt.
 */
class PaymentConfirmationController extends Controller
{
    public function store(AdminBillingReasonRequest $request, string $payment, WorkspaceResolver $workspaces, CurrentWorkspace $current, ConfirmManualPayment $confirm): RedirectResponse
    {
        $found = Payment::withoutWorkspaceScope()->find($payment) ?? abort(404);
        $context = $workspaces->find($found->workspace_id) ?? abort(404);

        /** @var User $staff */
        $staff = $request->user();

        try {
            $paid = $current->runAs($context, static fn (): Payment => $confirm->handle($staff, $found, $request->reason()));
        } catch (BillingActionRefused $refused) {
            return back()->with('error', $refused->message());
        }

        return back()->with('status', __('billing.admin.confirmed', ['number' => $paid->receipt_number]));
    }
}
