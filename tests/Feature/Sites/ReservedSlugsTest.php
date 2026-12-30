<?php

declare(strict_types=1);

use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
 * Websites at {APP_URL}/{slug} share the root with the app's own pages and the folders in public/.
 */

it('reserves the first part of every app page', function (): void {
    $taken = collect(Route::getRoutes()->getRoutes())
        ->reject(fn ($route): bool => str_starts_with((string) $route->getName(), 'sites.'))
        ->map(fn ($route): string => explode('/', $route->uri())[0])
        ->unique()
        ->filter(fn (string $name): bool => SiteAddress::isUsable($name))
        ->values()
        ->all();

    expect($taken)->toBe([]);
});

it('reserves the folders in public', function (): void {
    $taken = array_filter(array_map(basename(...), File::directories(public_path())), SiteAddress::isUsable(...));

    expect($taken)->toBe([]);
});

it('keeps websites off reserved names only', function (string $slug, bool $matches): void {
    expect(preg_match('#^'.SiteAddress::pathPattern().'$#', $slug) === 1)->toBe($matches);
})->with([
    'an app page' => ['login', false],
    'an app page with a hyphen' => ['ui-kit', false],
    'a slug that starts like one' => ['login-sara', true],
    'a website' => ['sara', true],
    'too short' => ['up', false],
]);
