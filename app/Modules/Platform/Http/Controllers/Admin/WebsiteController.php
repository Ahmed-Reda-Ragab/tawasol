<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Services\AuditTrail;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Every website, for staff (P1-20): a list searchable by name or address and filtered
 * by status, and one website with its owner, its reports, its audit history and the
 * suspend or lift form.
 */
class WebsiteController extends Controller
{
    public function index(Request $request, WebsiteModeration $websites): View
    {
        $term = trim($request->string('q')->toString());
        $statuses = $websites->statuses();
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, $statuses) ? $status : '';

        return view('admin.websites.index', [
            'websites' => $websites->search($term, $status === '' ? null : $status),
            'term' => $term,
            'status' => $status,
            'statuses' => $statuses,
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function show(string $website, WebsiteModeration $websites, WorkspaceResolver $workspaces, WorkspaceOwners $owners, AuditTrail $audit): View
    {
        $overview = $websites->find($website) ?? abort(404);

        return view('admin.websites.show', [
            'website' => $overview,
            'workspace' => $workspaces->find($overview->workspaceId),
            'owner' => $owners->ownerOf($overview->workspaceId),
            'reports' => AbuseReport::query()->where('website_id', $overview->id)->latest()->limit(20)->get(),
            'history' => $audit->of(AuditTrail::WEBSITE, $overview->id),
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
