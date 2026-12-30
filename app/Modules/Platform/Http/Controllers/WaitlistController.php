<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Platform\Actions\JoinWaitlist;
use App\Modules\Platform\Enums\BetaMode;
use App\Modules\Platform\Http\Requests\JoinWaitlistRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The beta waitlist (P2-16): in waitlist mode the sign-up page posts here instead of
 * creating an account, then shows the thank-you page. The same thanks follow an email
 * already on the list, so the form never tells whether an address is known. In any other
 * mode there is no waitlist, and both routes are a 404.
 */
class WaitlistController extends Controller
{
    public function store(JoinWaitlistRequest $request, JoinWaitlist $join): RedirectResponse
    {
        abort_unless(BetaMode::configured() === BetaMode::Waitlist, 404);

        if (! $request->isFromBot()) {
            /** @var array{name: string, email: string, profession: string, colleague?: string|null} $input */
            $input = $request->validated();
            $join->handle($input, Locale::current());
        }

        return to_route('waitlist.show');
    }

    public function show(): View
    {
        abort_unless(BetaMode::configured() === BetaMode::Waitlist, 404);

        return view('auth.waitlist-thanks');
    }
}
