<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Gateways\ManualGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Billing for staff (S16-08): the manual payments waiting for confirmation, oldest first,
 * and a search for a workspace (by name or owner email) or a payment (by reference code or
 * receipt number) that leads to the workspace's billing page.
 */
class BillingController extends Controller
{
    private const int PENDING_LIMIT = 100;

    public function index(Request $request, WorkspaceDirectory $directory, WorkspaceResolver $workspaces): View
    {
        $term = trim($request->string('q')->toString());

        $pending = Payment::withoutWorkspaceScope()
            ->with('plan')
            ->where('gateway', ManualGateway::KEY)
            ->where('status', PaymentStatus::Pending)
            ->oldest()
            ->limit(self::PENDING_LIMIT)
            ->get();

        $found = $term === '' ? new Collection : Payment::withoutWorkspaceScope()
            ->with('plan')
            ->where(static fn ($query) => $query->where('reference', strtoupper($term))->orWhere('receipt_number', strtoupper($term)))
            ->get();

        return view('admin.billing.index', [
            'term' => $term,
            'pending' => $pending,
            'found' => $found,
            'workspaces' => $term === '' ? null : $directory->search($term, 10),
            'names' => $this->names($workspaces, $pending->concat($found)->pluck('workspace_id')->unique()->all()),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    /**
     * @param  array<int, string>  $workspaceIds
     * @return array<string, string|null> null for a deleted workspace
     */
    private function names(WorkspaceResolver $workspaces, array $workspaceIds): array
    {
        $names = [];

        foreach ($workspaceIds as $id) {
            $names[$id] = $workspaces->find($id)?->name;
        }

        return $names;
    }
}
