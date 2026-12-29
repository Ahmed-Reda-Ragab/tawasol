<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\ItemChoice;

/**
 * A section type that shows items the owner keeps elsewhere (the profile's experience,
 * projects…). The editor lets the owner show all of them or pick some, and cap how
 * many are shown. The choice is the section's binding:
 *
 *     {"source": "profile.projects", "ids": null | ["01J…", …], "limit": 6}
 *
 * ids null shows every item; a list shows only those, still in the owner's order.
 */
interface ChoosesItems extends SectionType
{
    public const string ALL = 'all';

    public const string CHOSEN = 'chosen';

    /**
     * Every item the owner can pick, in their order, named in the given language or else in another one.
     *
     * @return list<ItemChoice>
     */
    public function itemChoices(Locale $locale): array;

    /**
     * The ids the binding picks, or null when it shows every item.
     *
     * @param  array<string, mixed>|null  $binding
     * @return list<string>|null
     */
    public function chosenIds(?array $binding): ?array;

    /**
     * How many items the binding shows at most: its limit when valid, else the type's default.
     *
     * @param  array<string, mixed>|null  $binding
     */
    public function limit(?array $binding): int;

    /**
     * The most items the owner may show at once.
     */
    public function maxLimit(): int;

    /**
     * The dashboard page where the owner adds and orders the items, as a route name.
     */
    public function itemsRoute(): string;

    /**
     * The name of the list the items come from, in the dashboard language ("Experience").
     */
    public function itemsName(): string;
}
