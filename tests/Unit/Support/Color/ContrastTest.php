<?php

declare(strict_types=1);

use App\Support\Color\Contrast;

it('gives the relative luminance of a colour', function (string $hex, float $luminance): void {
    expect(Contrast::luminance($hex))->toEqualWithDelta($luminance, 0.0001);
})->with([
    'black' => ['#000000', 0.0],
    'white' => ['#ffffff', 1.0],
    'pure red' => ['#ff0000', 0.2126],
    'pure green' => ['#00ff00', 0.7152],
    'pure blue' => ['#0000ff', 0.0722],
    'a dark channel on the linear part of the curve' => ['#0a0a0a', 0.003035],
    'mid grey' => ['#777777', 0.184475],
    'upper case' => ['#FFFFFF', 1.0],
]);

it('gives the WCAG contrast ratio in either order', function (string $first, string $second, float $ratio): void {
    expect(Contrast::ratio($first, $second))->toEqualWithDelta($ratio, 0.01)
        ->and(Contrast::ratio($second, $first))->toEqualWithDelta($ratio, 0.01);
})->with([
    'black on white' => ['#000000', '#ffffff', 21.0],
    'the same colour' => ['#0f766e', '#0f766e', 1.0],
    'the lightest grey that passes AA on white' => ['#767676', '#ffffff', 4.54],
    'a grey just under AA on white' => ['#777777', '#ffffff', 4.48],
    'teal under white text' => ['#0f766e', '#ffffff', 5.47],
]);

it('picks the candidate that reads best on a background', function (string $background, string $best): void {
    expect(Contrast::bestOn($background, ['#ffffff', '#111111']))->toBe($best);
})->with([
    'a dark background' => ['#1e3a5f', '#ffffff'],
    'a light background' => ['#fde68a', '#111111'],
    'a mid violet, where near-black wins narrowly (4.47 to 4.23)' => ['#8b5cf6', '#111111'],
]);

it('keeps the first candidate on a tie', function (): void {
    expect(Contrast::bestOn('#000000', ['#ffffff', '#FFFFFF']))->toBe('#ffffff');
});

it('refuses anything but a #rrggbb colour', function (string $value): void {
    Contrast::luminance($value);
})->throws(InvalidArgumentException::class)->with([
    'a name' => ['red'],
    'short hex' => ['#fff'],
    'no hash' => ['ffffff'],
    'a trailing newline' => ["#ffffff\n"],
    'CSS after the colour' => ['#ffffff;}body{'],
]);
