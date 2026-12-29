<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\KeepPublishedWebsites;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Http\Requests\KeepPublishedWebsitesRequest;
use App\Modules\Billing\Models\PlanDowngrade;
use App\Modules\Billing\Services\Downgrades;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Sites\DTOs\PublishedWebsite;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Choosing which websites stay published when the plan drops (S16-06, plan §9.3). Without a
 * pending downgrade that would unpublish something, the page says nothing will change.
 */
class PublishedWebsitesController extends Controller
{
    public function edit(Downgrades $downgrades, PlanCatalog $catalog): View
    {
        $choice = $downgrades->choice();

        return view('billing.published-websites', [
            'choice' => $choice,
            'planName' => $choice !== null ? $catalog->name($choice['downgrade']->to_plan) : null,
            'kept' => $choice !== null ? $this->kept($choice) : [],
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(KeepPublishedWebsitesRequest $request, Downgrades $downgrades, KeepPublishedWebsites $keep): RedirectResponse
    {
        $choice = $downgrades->choice();

        if ($choice === null) {
            return to_route('billing.published-websites.edit');
        }

        /** @var User $owner */
        $owner = $request->user();

        try {
            $keep->handle($owner, $choice['downgrade'], $request->websiteIds());
        } catch (BillingActionRefused $refused) {
            return back()->withInput()->withErrors(['websites' => $refused->message()]);
        }

        return to_route('billing.published-websites.edit')->with('status', __('billing.downgrade.saved'));
    }

    /**
     * The websites ticked: the owner's choice, else the ones that would stay without one.
     *
     * @param  array{downgrade: PlanDowngrade, limit: int, websites: list<PublishedWebsite>}  $choice
     * @return list<string>
     */
    private function kept(array $choice): array
    {
        if ($choice['downgrade']->chosen_at !== null) {
            return array_values($choice['downgrade']->keep_website_ids ?? []);
        }

        return array_values(array_map(static fn (PublishedWebsite $website): string => $website->id, array_slice($choice['websites'], 0, $choice['limit'])));
    }
}
