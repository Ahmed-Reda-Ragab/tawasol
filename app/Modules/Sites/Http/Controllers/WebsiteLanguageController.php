<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\ChangeWebsiteLanguages;
use App\Modules\Sites\Http\Requests\UpdateWebsiteLanguagesRequest;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The website's languages (P2-09), chosen on the website page: Arabic only, English only,
 * or both with one of them as the default. Switching keeps the content of every language
 * (ChangeWebsiteLanguages); visitors see the change with the next publish.
 */
class WebsiteLanguageController extends Controller
{
    public function update(UpdateWebsiteLanguagesRequest $request, Website $website, ChangeWebsiteLanguages $change): RedirectResponse
    {
        Gate::authorize('update', $website);

        $change->handle($website, $request->locales());

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.languages_saved'));
    }
}
