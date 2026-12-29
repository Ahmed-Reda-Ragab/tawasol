<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Support\Arr;

/**
 * Billing in the workspace export (P3-13, P4-03): every subscription the workspace
 * had and every payment with its receipt number, oldest first, each with its plan key.
 */
final class BillingWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{subscriptions: list<array<string, mixed>>, payments: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'subscriptions' => Subscription::query()->with('plan')->oldest()->oldest('id')->get()->map(self::row(...))->values()->all(),
            'payments' => Payment::query()->with('plan')->oldest()->oldest('id')->get()->map(self::row(...))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Subscription|Payment $model): array
    {
        return ['plan' => $model->plan->key]
            + Arr::except($model->attributesToArray(), ['workspace_id', 'plan']);
    }
}
