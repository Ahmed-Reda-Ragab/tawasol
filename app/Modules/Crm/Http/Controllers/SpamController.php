<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\SpamBlock;
use App\Modules\Crm\Services\FormIntake;
use App\Modules\Crm\Services\SpamFolder;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The spam folder (P3-08): the submissions held as possible spam, newest first, with
 * "Not spam" (update), which makes the lead and sends its alerts, and delete; the block
 * list sits on the same page. Held submissions made no lead and alerted nobody, and are
 * deleted after crm.spam.purge_after_days days. A submission that is not in the folder
 * is not found here.
 */
class SpamController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(SpamFolder $folder, WebsiteDirectory $websites): View
    {
        Gate::authorize('viewAny', FormSubmission::class);

        $submissions = $folder->query()->latest()->latest('id')->paginate(self::PER_PAGE);
        $websiteIds = $submissions->getCollection()->pluck('website_id')->filter()->unique()->values()->all();

        return view('spam.index', [
            'submissions' => $submissions,
            'websiteNames' => $websites->names(array_values(array_map(strval(...), $websiteIds))),
            'blocks' => SpamBlock::query()->latest()->latest('id')->get(),
            'purgeDays' => (int) config('crm.spam.purge_after_days', 30),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    /**
     * "Not spam": the lead is made and announced; its page opens.
     */
    public function update(Request $request, FormSubmission $submission, SpamFolder $folder, FormIntake $intake): RedirectResponse
    {
        Gate::authorize('update', $submission);
        abort_unless($folder->holds($submission), 404);

        /** @var User $member */
        $member = $request->user();
        $lead = $intake->release($submission, $member);

        if ($lead === null) {
            return to_route('spam.index')->with('status', __('crm.spam.already_released'));
        }

        return to_route('leads.show', $lead)->with('status', __('crm.spam.released'));
    }

    public function destroy(FormSubmission $submission, SpamFolder $folder): RedirectResponse
    {
        Gate::authorize('delete', $submission);
        abort_unless($folder->holds($submission), 404);

        $submission->delete();

        return to_route('spam.index')->with('status', __('crm.spam.deleted'));
    }
}
