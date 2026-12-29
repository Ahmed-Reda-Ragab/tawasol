<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * "Your data" (P3-13): the CSV exports of contacts and leads, which need the `crm.export`
 * plan feature, and the export of the whole workspace, for its owner. Deleting the account
 * and workspace is on the account settings page.
 */
class DataController extends Controller
{
    public function show(Request $request, CurrentWorkspace $current, Entitlements $entitlements, WorkspaceOwners $owners): View
    {
        $workspace = $current->require();

        return view('settings.data', [
            'canExportCsv' => $entitlements->for($workspace)->allows('crm.export'),
            'isOwner' => $owners->ownerOf($workspace->id)?->is($request->user()) === true,
        ]);
    }
}
