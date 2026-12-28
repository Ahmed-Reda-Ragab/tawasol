<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\NumberField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Support\Localization\LocalizedFormatter;

/**
 * A few big numbers with a label each, such as years of experience or projects
 * delivered. The number is shared by every language; what goes before and after
 * it ("+", "%") and the label are translated.
 */
final class StatsSection extends AbstractSectionType
{
    public const int MAX_ITEMS = 6;

    public const int MAX_NUMBER = 999_999_999;

    /**
     * The numbers of the demo items, in order; their words are in sections.defaults.stats.items.
     *
     * @var list<int|float>
     */
    private const array DEFAULT_NUMBERS = [8, 120, 98, 4.9];

    public function key(): string
    {
        return 'stats';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new RepeaterField('items', 'sections.fields.stats', [
                new NumberField('number', 'sections.fields.number', required: true, min: 0, max: self::MAX_NUMBER, step: 0.1, decimals: 1),
                new TextField('prefix', 'sections.fields.prefix', hint: 'sections.hints.prefix', maxLength: 8),
                new TextField('suffix', 'sections.fields.suffix', hint: 'sections.hints.suffix', maxLength: 12),
                new TextField('label', 'sections.fields.label', required: true, maxLength: 60),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['band', 'cards'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.stats.items', [], $locale->value);
        $items = is_array($items) ? array_values($items) : [];

        return [
            'title' => __('sections.defaults.stats.title', [], $locale->value),
            'items' => array_map(static fn (int|float $number, int $position): array => [
                'number' => $number,
                'prefix' => $items[$position]['prefix'] ?? '',
                'suffix' => $items[$position]['suffix'] ?? '',
                'label' => $items[$position]['label'] ?? '',
            ], self::DEFAULT_NUMBERS, array_keys(self::DEFAULT_NUMBERS)),
        ];
    }

    /**
     * The items with a number, formatted for the page language with Western digits
     * ("1,500", "4.9"). The views print each in a <bdi>, so it reads the same in RTL.
     *
     * Stored text is trimmed, so a word before or after the number ("years", "مليون")
     * gets its space back here, while a sign such as "+", "%", "/5" or "K" stays attached.
     *
     * @return array{stats: list<array{number: string, prefix: string, suffix: string, label: string}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $formatter = new LocalizedFormatter($site->locale);
        $stats = [];

        foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
            $number = is_array($item) ? ($item['number'] ?? null) : null;

            if (! is_array($item) || ! is_numeric($number)) {
                continue;
            }

            $stats[] = [
                'number' => $formatter->number(is_string($number) ? (float) $number : $number, 1),
                'prefix' => self::spaced(self::text($item['prefix'] ?? null), before: true),
                'suffix' => self::spaced(self::text($item['suffix'] ?? null), before: false),
                'label' => self::text($item['label'] ?? null),
            ];
        }

        return ['stats' => $stats];
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * The prefix or suffix with a space on the number's side when it is a word there
     * (two letters or more next to the number).
     */
    private static function spaced(string $text, bool $before): string
    {
        if ($before) {
            return preg_match('/\p{L}{2}$/u', $text) === 1 ? $text.' ' : $text;
        }

        return preg_match('/^\p{L}{2}/u', $text) === 1 ? ' '.$text : $text;
    }
}
