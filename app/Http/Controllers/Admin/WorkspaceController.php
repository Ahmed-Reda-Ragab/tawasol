<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Read-only list of every workspace, for staff (through the Workspace module's directory).
 */
class WorkspaceController extends Controller
{
    public function index(Request $request, WorkspaceDirectory $directory): View
    {
        $term = trim($request->string('q')->toString());

        return view('admin.workspaces.index', [
            'workspaces' => $directory->search($term),
            'term' => $term,
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
