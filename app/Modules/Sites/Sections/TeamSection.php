<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;
use Illuminate\Support\Str;

/**
 * The people behind the work (P2-19): each member with a photo from the website library, a
 * name, a role, a short bio and a link (a profile or a website). A member without a name is
 * left out; one without a photo shows the first letter of the name instead.
 */
final class TeamSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MAX_MEMBERS = 12;

    public function key(): string
    {
        return 'team';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new RepeaterField('items', 'sections.fields.members', [
                new ImageField('photo', 'sections.fields.photo'),
                new TextField('name', 'sections.fields.person_name', required: true, maxLength: 80),
                new TextField('role', 'sections.fields.member_role', maxLength: 80),
                new TextareaField('bio', 'sections.fields.bio', maxLength: 300, rows: 3),
                new UrlField('link', 'sections.fields.link', hint: 'sections.hints.member_link'),
            ], maxItems: self::MAX_MEMBERS),
        ];
    }

    public function variants(): array
    {
        return ['grid', 'list'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.team.items', [], $locale->value);

        return [
            'title' => __('sections.defaults.team.title', [], $locale->value),
            'intro' => __('sections.defaults.team.intro', [], $locale->value),
            'items' => array_map(static fn (array $item): array => [
                'photo' => null,
                'name' => $item['name'],
                'role' => $item['role'],
                'bio' => $item['bio'],
                'link' => null,
            ], is_array($items) ? array_values($items) : []),
        ];
    }

    /**
     * The members with a name, each link checked again and marked when it leaves the website.
     *
     * @return array{members: list<array{name: string, role: string, bio: string, initial: string, photo: string|null, link: string|null, external: bool}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $members = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $name = $this->textOf($item['name'] ?? null);

            if ($name === '') {
                continue;
            }

            $link = $this->urlOf($item['link'] ?? null);

            $members[] = [
                'name' => $name,
                'role' => $this->textOf($item['role'] ?? null),
                'bio' => $this->textOf($item['bio'] ?? null),
                'initial' => Str::upper(mb_substr($name, 0, 1)),
                'photo' => $this->imageOf($item['photo'] ?? null)?->uuid,
                'link' => $link,
                'external' => $this->isExternal($link),
            ];
        }

        return ['members' => $members];
    }
}
