<?php

declare(strict_types=1);

/*
 * Project-wide architecture rules.
 *
 * The Laravel preset assumes the flat app/ layout (models only in App\Models,
 * providers only in App\Providers...). Domain code lives in App\Modules
 * (plan §12.3), so those conventions are ignored there and replaced by the
 * module boundary rules in tests/Arch/ModulesTest.php.
 */

arch()->preset()->php();

arch()->preset()->security();

arch()->preset()->laravel()->ignoring('App\Modules');

arch('app code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('app code never calls debug helpers, exit or env()')
    ->expect(['dd', 'ddd', 'dump', 'env', 'exit', 'ray'])
    ->not->toBeUsed();
