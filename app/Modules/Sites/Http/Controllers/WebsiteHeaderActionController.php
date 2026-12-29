<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\UpdateHeaderAction;
use App\Modules\Sites\Http\Requests\UpdateWebsiteHeaderActionRequest;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The header's main button (P1-45), chosen on the website page: the contact, service
 * request or consultation form, or WhatsApp. Saved to the draft like every other change.
 */
class WebsiteHeaderActionController extends Controller
{
    public function update(UpdateWebsiteHeaderActionRequest $request, Website $website, UpdateHeaderAction $update): RedirectResponse
    {
        Gate::authorize('update', $website);

        $update->handle($website, $request->action());

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.header_action_saved'));
    }
}
