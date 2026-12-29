<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\UpdateAutoReply;
use App\Modules\Sites\Http\Requests\UpdateAutoReplyRequest;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A website's auto-reply to visitors who leave an email (P3-09), from the website's page.
 */
class WebsiteAutoReplyController extends Controller
{
    public function update(UpdateAutoReplyRequest $request, Website $website, UpdateAutoReply $update): RedirectResponse
    {
        Gate::authorize('update', $website);

        $update->handle($website, $request->boolean('enabled'), $request->texts());

        return to_route('websites.show', $website)->with('status', __('websites.auto_reply.saved'));
    }
}
