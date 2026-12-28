<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * Frequently asked questions with their answers. Besides the visible list, the views
 * print the questions as schema.org FAQPage JSON-LD for search engines.
 */
final class FaqSection extends AbstractSectionType
{
    public const int MAX_ITEMS = 20;

    /**
     * Every character that could end the script element or break out of an attribute is
     * escaped (<, >, &, ' and "), so owner text can never close the <script> it is printed in.
     */
    public const int JSON_LD_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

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
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new RepeaterField('items', 'sections.fields.questions', [
                new TextField('question', 'sections.fields.question', required: true, maxLength: 200),
                new TextareaField('answer', 'sections.fields.answer', required: true, maxLength: 1000, rows: 4),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['accordion', 'columns'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.faq.items', [], $locale->value);

        return [
            'title' => __('sections.defaults.faq.title', [], $locale->value),
            'intro' => __('sections.defaults.faq.intro', [], $locale->value),
            'items' => array_map(static fn (mixed $item): array => [
                'question' => is_array($item) ? ($item['question'] ?? '') : '',
                'answer' => is_array($item) ? ($item['answer'] ?? '') : '',
            ], is_array($items) ? array_values($items) : []),
        ];
    }

    /**
     * The questions that have text, and their FAQPage JSON-LD (null when no question has an answer).
     *
     * @return array{questions: list<array{question: string, answer: string}>, jsonLd: string|null}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $questions = [];

        foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
            $question = is_array($item) && is_string($item['question'] ?? null) ? trim($item['question']) : '';
            $answer = is_array($item) && is_string($item['answer'] ?? null) ? trim($item['answer']) : '';

            if ($question !== '') {
                $questions[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return ['questions' => $questions, 'jsonLd' => $this->jsonLd($questions)];
    }

    /**
     * schema.org FAQPage for the answered questions, safe to print inside <script type="application/ld+json">.
     *
     * @param  list<array{question: string, answer: string}>  $questions
     */
    public function jsonLd(array $questions): ?string
    {
        $answered = array_values(array_filter($questions, static fn (array $item): bool => $item['answer'] !== ''));

        if ($answered === []) {
            return null;
        }

        return json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $answered),
        ], self::JSON_LD_FLAGS);
    }
}
