<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\Validator;

/**
 * Every field of a section type, with the sub-fields of its lists, keyed by their rule key
 * ("title", "items.*.question").
 *
 * @return array<string, Field>
 */
function sectionTypeFields(SectionType $type): array
{
    $fields = [];

    foreach ($type->fields() as $field) {
        $fields[$field->key] = $field;

        if ($field instanceof RepeaterField) {
            foreach ($field->fields as $itemField) {
                $fields["{$field->key}.*.{$itemField->key}"] = $itemField;
            }
        }
    }

    return $fields;
}

it('names every section type, its description and each of its layouts in both languages', function (string $locale): void {
    $missing = [];

    foreach (app(SectionRegistry::class)->all() as $type) {
        foreach (["sections.types.{$type->key()}", "editor.types.{$type->key()}"] as $key) {
            if (! trans()->hasForLocale($key, $locale)) {
                $missing[] = $key;
            }
        }

        foreach ($type->variants() as $variant) {
            if (! trans()->hasForLocale("editor.variants.{$variant}", $locale)) {
                $missing[] = "editor.variants.{$variant}";
            }
        }
    }

    expect($missing)->toBe([]);
})->with(['ar', 'en']);

it('labels every field and its hint in both languages', function (string $locale): void {
    $missing = [];

    foreach (app(SectionRegistry::class)->all() as $type) {
        foreach (sectionTypeFields($type) as $key => $field) {
            foreach (array_filter([$field->label, $field->hint]) as $line) {
                if (! trans()->hasForLocale($line, $locale)) {
                    $missing[] = "{$type->key()}.{$key}: {$line}";
                }
            }
        }
    }

    expect($missing)->toBe([]);
})->with(['ar', 'en']);

it('refuses a javascript: address in every link field of every section type', function (): void {
    $checked = [];

    foreach (app(SectionRegistry::class)->all() as $type) {
        foreach (sectionTypeFields($type) as $key => $field) {
            if (! $field instanceof UrlField) {
                continue;
            }

            $path = str_replace('*', '0', $key);
            $data = [];
            data_set($data, $path, 'javascript:alert(1)');

            expect(Validator::make($data, $type->rules())->errors()->has($path))->toBeTrue("{$type->key()}.{$key} accepts javascript:");
            $checked[] = "{$type->key()}.{$key}";
        }
    }

    expect($checked)->toContain('hero.secondary_url', 'about.button_url', 'cta.button_url');
});

it('starts list sections with the same demo items in both languages, aligned under one id each', function (string $key, string $list): void {
    $type = app(SectionRegistry::class)->find($key);
    $locales = [Locale::Arabic, Locale::English];

    $content = app(SectionForm::class)->sanitize($type, [
        'ar' => $type->defaults(Locale::Arabic, 'freelancer'),
        'en' => $type->defaults(Locale::English, 'freelancer'),
    ], $locales);

    expect($content['ar'][$list])->not->toBeEmpty()
        ->and(array_column($content['ar'][$list], 'id'))->toBe(array_column($content['en'][$list], 'id'))
        ->and(array_column($content['ar'][$list], 'id'))->each->toMatch('/^[0-9a-z]{26}$/');
})->with([
    'about checklist' => ['about', 'checklist'],
    'features' => ['features', 'items'],
    'stats' => ['stats', 'items'],
    'faq' => ['faq', 'items'],
    'process' => ['process', 'items'],
    'team' => ['team', 'items'],
    'hero slider' => ['hero_slider', 'slides'],
]);

it('shares each stat number and feature icon across languages', function (): void {
    $locales = [Locale::Arabic, Locale::English];
    $registry = app(SectionRegistry::class);

    $stats = app(SectionForm::class)->sanitize($registry->find('stats'), [
        'ar' => ['items' => [['number' => '4.9', 'suffix' => '/5', 'label' => 'متوسط التقييم']]],
        'en' => ['items' => [['number' => '7', 'suffix' => '/5', 'label' => 'Average rating']]],
    ], $locales);
    $features = app(SectionForm::class)->sanitize($registry->find('features'), [
        'ar' => ['items' => [['icon' => 'bolt', 'title' => 'سرعة']]],
        'en' => ['items' => [['icon' => 'heart', 'title' => 'Speed']]],
    ], $locales);

    expect($stats['en']['items'][0])->toMatchArray(['number' => 4.9, 'suffix' => '/5', 'label' => 'Average rating'])
        ->and($features['en']['items'][0])->toMatchArray(['icon' => 'bolt', 'title' => 'Speed']);
});

it('accepts stat numbers with at most one decimal place', function (mixed $number, bool $passes): void {
    $rules = app(SectionRegistry::class)->find('stats')->rules();

    expect(Validator::make(['items' => [['number' => $number, 'label' => 'Projects']]], $rules)->passes())->toBe($passes);
})->with([
    'a whole number' => [120, true],
    'one decimal place' => ['4.9', true],
    'two decimal places' => ['4.95', false],
    'below zero' => [-1, false],
    'missing' => [null, false],
]);

it('sketches each layout of the content and pricing sections with a wireframe of its own', function (string $type): void {
    $generic = view('websites.editor.wireframe', ['variant' => 'no-such-layout'])->render();
    $sketches = [];

    foreach (app(SectionRegistry::class)->find($type)->variants() as $variant) {
        $sketches[$variant] = view('websites.editor.wireframe', ['variant' => $variant, 'typeKey' => $type])->render();
    }

    expect($sketches)->each->not->toBe($generic)
        ->and(array_unique($sketches))->toHaveCount(count($sketches));
})->with(['pricing', 'custom_content', 'process', 'team', 'hero_slider']);
