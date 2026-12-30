<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SecurityHeaders;
use App\Modules\Directory\Actions\SendQuoteRequest;
use App\Modules\Directory\DTOs\ListingCard;
use App\Modules\Directory\Http\Requests\QuoteRequestRequest;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Directory\Services\ListingCards;
use App\Modules\Directory\Services\QuoteRequests;
use App\Modules\Sites\Contracts\FormProtection;
use App\Support\Privacy\IpHash;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Request a quote": a visitor picks a field, then up to three professionals themselves, and
 * writes the request once. Each one chosen gets it as a lead.
 */
class QuoteRequestController extends Controller
{
    private const string FORM = 'quote-request';

    private const string SENT = 'quote_request_sent';

    public function create(Request $request, QuoteRequests $quotes, DirectoryCatalog $catalog, ListingCards $cards, FormProtection $protection): View
    {
        $categories = $quotes->categories();
        $category = $this->chosen($request, 'category', array_keys($categories));
        $governorate = $this->chosen($request, 'governorate', $catalog->governorateKeys());
        $inputs = $protection->inputs(self::FORM);

        if ($inputs['site_key'] !== null) {
            $request->attributes->set(SecurityHeaders::CHALLENGE_ORIGIN, $inputs['origin']);
        }

        return view('directory.quote', [
            'categories' => $categories,
            'governorates' => $catalog->governorates(),
            'category' => $category,
            'governorate' => $governorate,
            'cards' => $category === null ? [] : $cards->for($quotes->candidates($category, $governorate), Locale::current()),
            'maxChoices' => QuoteRequests::maxChoices(),
            'protection' => $inputs,
            'sentTo' => (array) $request->session()->get(self::SENT, []),
        ]);
    }

    public function store(QuoteRequestRequest $request, QuoteRequests $quotes, ListingCards $cards, FormProtection $protection, SendQuoteRequest $send): RedirectResponse
    {
        $details = $request->details();
        $ids = $request->listingIds();
        $chosen = array_values(array_filter(
            $quotes->candidates($details->category, $details->governorate),
            static fn (DirectoryListing $listing): bool => in_array($listing->id, $ids, true),
        ));
        $page = to_route('explore.quote.create', array_filter(['category' => $details->category, 'governorate' => $details->governorate]));

        if (count($chosen) !== count($ids)) {
            return $page->withInput()->withErrors(['professionals' => __('directory.quote.gone')]);
        }

        $screening = $protection->screen(self::FORM, $request);

        if ($screening->error !== null) {
            return $page->withInput()->withErrors(['form' => $screening->error]);
        }

        if ($send->handle($chosen, $details, $screening, IpHash::of($request->ip()), $request->userAgent()) === 0) {
            return $page->withInput()->withErrors(['form' => __('forms.errors.failed')]);
        }

        return to_route('explore.quote.create')->with(self::SENT, array_map(
            static fn (ListingCard $card): string => $card->name,
            $cards->for($chosen, Locale::current()),
        ));
    }

    /**
     * The value from the address when it is one of the allowed keys.
     *
     * @param  list<string>  $allowed
     */
    private function chosen(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
