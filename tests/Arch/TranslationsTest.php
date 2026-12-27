<?php

declare(strict_types=1);

/*
 * Every UI string exists in both languages (ADR-001): lang/ar and lang/en
 * hold the same files, the same keys and the same :placeholders.
 */

$langPath = dirname(__DIR__, 2).'/lang';

$translationGroups = static function () use ($langPath): array {
    $files = [...glob($langPath.'/ar/*.php') ?: [], ...glob($langPath.'/en/*.php') ?: []];

    return array_values(array_unique(array_map(
        static fn (string $file): string => basename($file, '.php'),
        $files,
    )));
};

$flatten = static function (array $lines, string $prefix = '') use (&$flatten): array {
    $flat = [];

    foreach ($lines as $key => $line) {
        if (is_array($line)) {
            $flat += $flatten($line, $prefix.$key.'.');
        } else {
            $flat[$prefix.$key] = (string) $line;
        }
    }

    return $flat;
};

$placeholdersIn = static function (string $line): array {
    preg_match_all('/:([a-z_]+)/', $line, $matches);

    $placeholders = array_values(array_unique($matches[1]));
    sort($placeholders);

    return $placeholders;
};

test('translation group exists in both languages with the same keys and placeholders', function (string $group) use ($langPath, $flatten, $placeholdersIn): void {
    $arabicFile = "{$langPath}/ar/{$group}.php";
    $englishFile = "{$langPath}/en/{$group}.php";

    expect($arabicFile)->toBeFile()
        ->and($englishFile)->toBeFile();

    $arabic = $flatten(require $arabicFile);
    $english = $flatten(require $englishFile);

    expect(array_keys(array_diff_key($english, $arabic)))->toBe([], "Keys missing from lang/ar/{$group}.php")
        ->and(array_keys(array_diff_key($arabic, $english)))->toBe([], "Keys missing from lang/en/{$group}.php");

    foreach ($english as $key => $line) {
        expect($placeholdersIn($arabic[$key]))->toBe($placeholdersIn($line), "Placeholders differ for {$group}.{$key}");
    }
})->with($translationGroups);
