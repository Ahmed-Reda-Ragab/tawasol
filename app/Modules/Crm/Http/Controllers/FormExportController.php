<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\CsvDownload;
use App\Modules\Crm\Services\FormCsvExport;
use App\Modules\Platform\Contracts\AuditLog;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The CSV of one form's submissions (S27), named by the section the form is on, behind the
 * `crm.export` plan feature and audited like the other exports (CrmExportController). A
 * form this workspace has no submissions from is a 404.
 */
class FormExportController extends Controller
{
    public function show(Request $request, string $section, CurrentWorkspace $current, Entitlements $entitlements, FormCsvExport $export, CsvDownload $download, AuditLog $audit): StreamedResponse|RedirectResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $workspace = $current->require();

        if (! $entitlements->for($workspace)->allows('crm.export')) {
            return to_route('settings.data')->with('error', __('data.exports.locked'))->with('upgrade', 'crm.export');
        }

        $rows = $export->count($section);

        abort_if($rows === 0, 404);

        /** @var User $user */
        $user = $request->user();
        $timezone = $user->timezone ?? $workspace->timezone;

        $audit->record($user->id, 'crm.form_exported', AuditLog::WORKSPACE, $workspace->id, ['rows' => $rows, 'section' => $section]);

        return $download->stream('form', $timezone, static fn (): iterable => $export->rows($section, $timezone));
    }
}
