<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\CurrentWebsite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The shell's website switcher (P4-08): remembers the website chosen for this workspace in
 * the owner's session and opens its page. Another workspace's website is not found.
 */
class CurrentWebsiteController extends Controller
{
    public function update(Request $request, CurrentWebsite $current): RedirectResponse
    {
        $website = Website::query()->find($request->string('website')->toString()) ?? abort(404);

        Gate::authorize('view', $website);

        $current->remember($website);

        return to_route('websites.show', $website);
    }
}
