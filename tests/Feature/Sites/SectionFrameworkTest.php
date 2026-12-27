<?php

declare(strict_types=1);

use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;
use Tests\Fixtures\Sites\FaqSection;

function faqSection(array $variants = ['list']): FaqSection
{
    return new FaqSection($variants);
}

/**
 * @param  array<string, mixed>  $content
 * @return list<string>
 */
function sectionErrors(array $content): array
{
    return array_keys(Validator::make($content, faqSection()->rules())->errors()->toArray());
}

it('builds validation rules from the fields, including each repeater item', function (array $content, array $failing): void {
    expect(sectionErrors($content))->toBe($failing);
})->with([
    'valid' => [['title' => 'FAQ', 'align' => 'center', 'numbered' => true, 'items' => [['question' => 'Why?']]], []],
    'title missing' => [['align' => 'start'], ['title']],
    'title too long' => [['title' => str_repeat('a', 21)], ['title']],
    'unknown option' => [['title' => 'FAQ', 'align' => 'justify'], ['align']],
    'not a boolean' => [['title' => 'FAQ', 'numbered' => 'maybe'], ['numbered']],
    'too many items' => [['title' => 'FAQ', 'items' => [['question' => 'a'], ['question' => 'b'], ['question' => 'c']]], ['items']],
    'item field missing' => [['title' => 'FAQ', 'items' => [['question' => '']]], ['items.0.question']],
]);

it('purifies rich text, casts toggles and drops values no field declares', function (): void {
    $clean = faqSection()->sanitize([
        'title' => 'FAQ',
        'intro' => '<p onclick="steal()">Hi <script>alert(1)</script><a href="javascript:x">link</a></p>',
        'numbered' => '1',
        'injected' => '<b>not a field</b>',
    ]);

    expect($clean)->toHaveKeys(['title', 'intro', 'numbered'])
        ->not->toHaveKey('injected')
        ->and($clean['intro'])->not->toContain('script', 'onclick', 'javascript')
        ->and($clean['numbered'])->toBeTrue();
});

it('finds registered section types by key and nothing for unknown keys', function (): void {
    $registry = new SectionRegistry;
    $registry->register(faqSection());

    expect($registry->find('faq')?->key())->toBe('faq')
        ->and($registry->find('carousel'))->toBeNull()
        ->and(faqSection()->schemaVersion())->toBe(1)
        ->and(faqSection()->upgrade(['title' => 'x'], 1))->toBe(['title' => 'x']);
});

it('refuses a second type with the same key', function (): void {
    $registry = new SectionRegistry;
    $registry->register(faqSection());

    $registry->register(faqSection());
})->throws(InvalidArgumentException::class, 'already registered');

it('refuses a type without a variant', function (): void {
    (new SectionRegistry)->register(faqSection([]));
})->throws(InvalidArgumentException::class, 'needs at least one variant');
