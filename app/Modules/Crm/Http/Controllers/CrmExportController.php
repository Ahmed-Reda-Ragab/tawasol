<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\CrmCsvExport;
use App\Modules\Platform\Contracts\AuditLog;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The CSV export of the workspace's contacts or leads (P3-13), behind the `crm.export`
 * plan feature. Streamed row by row, UTF-8 with a byte order mark so Excel shows Arabic,
 * with formula-like cells neutralized (CrmCsvExport). Every export is audited with its
 * row count. Without the feature, the owner goes back to the data settings, which offer
 * the upgrade.
 *
 * The rows are read while the response is sent, after the middleware has closed the
 * workspace, so the stream opens it again.
 */
class CrmExportController extends Controller
{
    public function show(Request $request, string $dataset, CurrentWorkspace $current, Entitlements $entitlements, CrmCsvExport $export, AuditLog $audit): StreamedResponse|RedirectResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $workspace = $current->require();

        if (! $entitlements->for($workspace)->allows('crm.export')) {
            return to_route('settings.data')->with('error', __('data.exports.locked'))->with('upgrade', 'crm.export');
        }

        /** @var User $user */
        $user = $request->user();
        $timezone = $user->timezone ?? $workspace->timezone;

        $audit->record($user->id, "crm.{$dataset}_exported", AuditLog::WORKSPACE, $workspace->id, ['rows' => $export->count($dataset)]);

        return response()->streamDownload(
            static function () use ($current, $workspace, $export, $dataset, $timezone): void {
                $current->runAs($workspace, static function () use ($export, $dataset, $timezone): void {
                    $output = fopen('php://output', 'wb');

                    if ($output === false) {
                        return;
                    }

                    fwrite($output, "\xEF\xBB\xBF");

                    foreach ($export->rows($dataset, $timezone) as $row) {
                        fputcsv($output, $row, ',', '"', '');
                    }

                    fclose($output);
                });
            },
            "{$dataset}-".now()->setTimezone($timezone)->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private'],
        );
    }
}
