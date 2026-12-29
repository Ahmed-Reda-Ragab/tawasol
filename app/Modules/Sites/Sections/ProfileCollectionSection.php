<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\ProfileItemChoice;
use App\Modules\Sites\Contracts\ChoosesItems;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\ItemChoice;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * A section that shows one of the profile's lists (P2-04), read live through the
 * ProfileCollections contract: experience, education, skills, projects or
 * certifications. Its key is the list's key. The section stores only a title and an
 * introduction; the binding picks the items (all or chosen ids) and caps how many show.
 *
 * Views receive $items, the list's DTOs in the page language. Without items a public
 * page leaves the section out and the preview says where to add them.
 */
abstract class ProfileCollectionSection extends AbstractSectionType implements ChoosesItems
{
    public const int MAX_LIMIT = 24;

    public function __construct(protected readonly ProfileCollections $collections) {}

    /**
     * How many items a new section shows.
     */
    abstract protected function defaultLimit(): int;

    /**
     * The list's items in the given language, in the owner's order.
     *
     * @param  list<string>|null  $ids
     * @return list<object>
     */
    abstract protected function items(Locale $locale, ?array $ids, int $limit): array;

    public function category(): SectionCategory
    {
        return SectionCategory::ProfileBound;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
        ];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __("sections.defaults.{$this->key()}.title", [], $locale->value),
            'intro' => '',
        ];
    }

    public function defaultBinding(): array
    {
        return ['source' => 'profile.'.$this->key(), 'ids' => null, 'limit' => $this->defaultLimit()];
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['items' => $this->items($site->locale, $this->chosenIds($binding), $this->limit($binding))];
    }

    public function itemChoices(Locale $locale): array
    {
        return array_map(
            static fn (ProfileItemChoice $choice): ItemChoice => new ItemChoice($choice->id, $choice->label, $choice->detail),
            $this->collections->choices($this->key(), $locale),
        );
    }

    public function chosenIds(?array $binding): ?array
    {
        $ids = $binding['ids'] ?? null;

        return is_array($ids) ? array_values(array_filter($ids, is_string(...))) : null;
    }

    public function limit(?array $binding): int
    {
        $limit = $binding['limit'] ?? null;

        return is_int($limit) && $limit >= 1 && $limit <= $this->maxLimit() ? $limit : $this->defaultLimit();
    }

    public function maxLimit(): int
    {
        return self::MAX_LIMIT;
    }

    public function itemsRoute(): string
    {
        return "profile.{$this->key()}.index";
    }

    public function itemsName(): string
    {
        $name = __("profile.collections.{$this->key()}.title");

        return is_string($name) ? $name : $this->key();
    }
}
