<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Modules\Platform\Actions\RecordAbuseReport;
use App\Modules\Platform\Enums\AbuseReason;
use App\Modules\Platform\Http\Requests\StoreAbuseReportRequest;
use App\Modules\Sites\Contracts\WebsiteModeration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Report this site" (P1-21, plan §13): every public website links here, on Tawasol's
 * own address so the form never runs on a host the website's owner controls. Anyone
 * may report; the route is rate limited and the form has a honeypot. The link carries
 * the website's language (?lang=), which becomes the session's language like the
 * language switcher does. An unknown or deleted address is a 404.
 */
class AbuseReportController extends Controller
{
    public const string SENT = 'abuse_report_sent';

    public function create(Request $request, WebsiteModeration $websites, string $site): View|RedirectResponse
    {
        $website = $websites->findByAddress($site) ?? abort(404);
        $locale = Locale::tryFrom($request->string('lang')->toString());

        if ($locale !== null) {
            $request->session()->put(SetLocale::SESSION_KEY, $locale->value);

            return to_route('abuse-reports.create', ['site' => $website->slug]);
        }

        return view('abuse-reports.create', [
            'website' => $website,
            'reasons' => AbuseReason::options(),
            'honeypot' => StoreAbuseReportRequest::HONEYPOT,
            'sent' => $request->session()->get(self::SENT) === $website->slug,
        ]);
    }

    public function store(StoreAbuseReportRequest $request, WebsiteModeration $websites, RecordAbuseReport $record, string $site): RedirectResponse
    {
        $website = $websites->findByAddress($site) ?? abort(404);

        if (! $request->isFromBot()) {
            $record->handle($website, $request->reason(), $request->details(), $request->reporterEmail(), $request->ip());
        }

        return to_route('abuse-reports.create', ['site' => $website->slug])->with(self::SENT, $website->slug);
    }
}
