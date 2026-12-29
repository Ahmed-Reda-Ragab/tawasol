<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Content\Services\HelpCenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The help center (P4-12): index lists the articles by category, or those of one category
 * (?category=), or the ones a search finds (?q=, in titles and summaries); show is one
 * article with the others of its category. Public, in the visitor's language.
 */
class HelpArticleController extends Controller
{
    public function index(Request $request, HelpCenter $help): View
    {
        $locale = Locale::current();
        $query = trim(mb_substr($request->string('q')->toString(), 0, 100));
        $category = in_array($request->query('category'), HelpCenter::CATEGORIES, true) ? (string) $request->query('category') : null;

        return view('help.index', [
            'query' => $query,
            'category' => $category,
            'categories' => HelpCenter::CATEGORIES,
            'results' => $query !== '' ? $help->search($query, $locale) : null,
            'groups' => $help->byCategory($locale, $category),
        ]);
    }

    public function show(HelpCenter $help, string $article): View
    {
        $page = $help->find($article, Locale::current()) ?? abort(404);

        return view('help.show', [
            'page' => $page,
            'related' => $help->related($page),
        ]);
    }
}
