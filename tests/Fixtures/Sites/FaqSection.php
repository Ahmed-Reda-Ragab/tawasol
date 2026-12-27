<?php

declare(strict_types=1);

namespace Tests\Fixtures\Sites;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\RichTextField;
use App\Modules\Sites\DTOs\Fields\SelectField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\AbstractSectionType;

/**
 * A section type using every field type, for the section framework tests.
 */
final class FaqSection extends AbstractSectionType
{
    /**
     * @param  list<string>  $variants
     */
    public function __construct(
        private readonly array $variants = ['list'],
        private readonly int $version = 1,
    ) {}

    public function schemaVersion(): int
    {
        return $this->version;
    }

    /**
     * Version 2 renamed "heading" to "title".
     */
    public function upgrade(array $content, int $fromVersion): array
    {
        if ($fromVersion < 2 && array_key_exists('heading', $content)) {
            $content['title'] = $content['heading'];
            unset($content['heading']);
        }

        return $content;
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['owner' => $site->profile->name ?? 'nobody'];
    }

    public function key(): string
    {
        return 'faq';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', required: true, maxLength: 20),
            new RichTextField('intro', 'sections.fields.intro'),
            new SelectField('align', 'sections.fields.subtitle', ['start' => 'sections.fields.title', 'center' => 'sections.fields.body']),
            new ToggleField('numbered', 'sections.fields.show_prices'),
            new RepeaterField('items', 'sections.fields.body', [
                new TextField('question', 'sections.fields.title', required: true),
            ], maxItems: 2),
        ];
    }

    public function variants(): array
    {
        return $this->variants;
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return ['title' => $locale === Locale::Arabic ? 'أسئلة' : 'Questions'];
    }
}
