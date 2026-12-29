<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\ProfileItem;
use App\Support\Localization\TranslatedContent;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The pages every profile list shares (P2-02): the list in the owner's order with up
 * and down buttons, and the add and edit forms, whose fields are the list's own partial
 * (profile/items/forms/{collection}).
 */
abstract class ProfileItemController extends Controller
{
    /**
     * The list in the owner's order. A language counts as "in use" once any item has
     * its name in it; items missing a language in use get a badge.
     */
    protected function listPage(ProfileCollection $collection): View
    {
        $model = $collection->model();
        Gate::authorize('viewAny', $model);

        /** @var Collection<int, Model&ProfileItem&TranslatedContent> $items */
        $items = $model::query()->orderBy('sort_order')->orderBy('created_at')->get();
        $title = $collection->titleAttribute();

        $localesInUse = array_values(array_filter(
            Locale::cases(),
            static fn (Locale $locale): bool => $items->contains(static fn (TranslatedContent $item): bool => $item->hasTranslation($title, $locale->value)),
        ));

        return view('profile.items.index', [
            'collection' => $collection,
            'items' => $items,
            'localesInUse' => count($localesInUse) > 1 ? $localesInUse : [],
        ]);
    }

    /**
     * The add or edit page of one item.
     *
     * @param  array<string, mixed>  $extra  more data for the list's form partial
     */
    protected function formPage(ProfileCollection $collection, Model&ProfileItem $item, array $extra = []): View
    {
        return view($item->exists ? 'profile.items.edit' : 'profile.items.create', [
            'collection' => $collection,
            'item' => $item,
            'locales' => Translations::startingWith(app(CurrentWorkspace::class)->require()->defaultLocale),
            'months' => $this->monthNames(),
            ...$extra,
        ]);
    }

    /**
     * Back to the list with a status message: created, updated or deleted.
     */
    protected function backToList(ProfileCollection $collection, string $status): RedirectResponse
    {
        return to_route($collection->route('index'))->with('status', __("profile.item_status.{$status}"));
    }

    /**
     * The months by number, named in the dashboard language.
     *
     * @return array<int, string>
     */
    private function monthNames(): array
    {
        $names = [];

        foreach (range(1, 12) as $month) {
            $names[$month] = CarbonImmutable::createFromDate(2000, $month, 1)->locale(app()->getLocale())->monthName;
        }

        return $names;
    }
}
