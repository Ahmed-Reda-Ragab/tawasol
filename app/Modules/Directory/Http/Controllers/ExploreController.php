<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Directory\Services\DirectorySearch;
use App\Modules\Directory\Services\ListingCards;
use App\Modules\Directory\Services\QuoteRequests;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The professionals directory: /explore, /explore/{category} and /explore/{category}/{governorate},
 * with a search (?q=), a place (?governorate=) and "works online" (?online=1). The filter form
 * posts the category as ?category=, which goes to that category's own address, so each one has
 * a single page to index. Pages with a filter, or with too few professionals, are not indexed.
 */
class ExploreController extends Controller
{
    private const int MAX_PAGE = 1000;

    public function index(Request $request, DirectorySearch $directory, DirectoryCatalog $catalog, ListingCards $cards, QuoteRequests $quotes, ?string $category = null, ?string $governorate = null): View|RedirectResponse
    {
        $search = trim(mb_substr($request->string('q')->toString(), 0, 100));
        $online = $request->boolean('online');

        if ($request->query->has('category') || $request->query->has('governorate')) {
            return $this->toOwnAddress($request, $catalog, $search, $online);
        }

        $page = min(max(1, $request->integer('page', 1)), self::MAX_PAGE);
        $listings = $directory->search($search, $category, $governorate, $online, $page)
            ->withPath($request->url())
            ->appends(array_filter(['q' => $search, 'online' => $online ? '1' : null]));

        $counts = $directory->counts();
        $quoteCategories = $quotes->categories($counts);

        return view('directory.index', [
            'cards' => $cards->for($listings->items(), Locale::current()),
            'listings' => $listings,
            'categories' => $catalog->categories(),
            'governorates' => $catalog->governorates(),
            'counts' => $counts,
            'takesQuotes' => $category === null ? $quoteCategories !== [] : isset($quoteCategories[$category]),
            'category' => $category,
            'governorate' => $governorate,
            'search' => $search,
            'online' => $online,
            'noindex' => $search !== '' || $online || $page > 1 || $listings->total() < (int) config('directory.min_indexable', 3),
        ]);
    }

    /**
     * A governorate alone has no page of its own, so it needs a category; without one it is
     * searched for by name.
     */
    private function toOwnAddress(Request $request, DirectoryCatalog $catalog, string $search, bool $online): RedirectResponse
    {
        $category = $request->query('category');
        $governorate = $request->query('governorate');
        $category = is_string($category) && in_array($category, $catalog->categoryKeys(), true) ? $category : null;
        $governorate = is_string($governorate) && in_array($governorate, $catalog->governorateKeys(), true) ? $governorate : null;

        if ($category === null && $governorate !== null) {
            $search = trim($search.' '.$catalog->governorate($governorate));
            $governorate = null;
        }

        return to_route('explore.index', array_filter([
            'category' => $category,
            'governorate' => $governorate,
            'q' => $search,
            'online' => $online ? '1' : null,
        ]));
    }
}
