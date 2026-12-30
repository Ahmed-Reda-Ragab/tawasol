<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Analytics\Contracts\Referrals;
use App\Modules\Invitations\Contracts\ColleagueInvitations;
use App\Modules\Sites\Contracts\WebsiteModeration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tawasol's home page (P4-12). A visit from the "Made with Tawasol" badge of a free-plan
 * website (P4-09) arrives as /?ref=badge&site={slug}: it is counted once as a referral, with
 * no cookie and nothing about the visitor (Analytics Referrals), then the visitor is sent
 * to the plain home page, so a reload or a shared link is not counted again. The address is
 * kept only when a website has it. An owner's invite link, /?ref=invite&code={code}, is counted
 * the same way and goes on to the sign-up page, which carries the code in its form.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request, Referrals $referrals, WebsiteModeration $websites, ColleagueInvitations $invitations): View|RedirectResponse
    {
        $source = $request->query('ref');

        if (! is_string($source)) {
            return view('welcome');
        }

        $site = $request->query('site');
        $website = is_string($site) && preg_match('/\A[a-z0-9-]{3,40}\z/', $site) === 1 ? $websites->findByAddress($site) : null;

        $referrals->record($request, $source, $website?->slug);

        $code = $request->query('code');

        if ($source === 'invite' && is_string($code) && $invitations->inviterName($code) !== null) {
            return to_route('register', ['colleague' => $code]);
        }

        return to_route('home');
    }
}
