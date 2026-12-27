<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\ServiceProvider;

/*
 * Module boundaries (ADR-006, plan §12.4).
 *
 * Rules are generated for every folder in app/Modules, so a new module is
 * covered as soon as its folder exists. A module's Contracts, DTOs and Events
 * are public; every other layer may only be used inside the module itself
 * (plus factories, seeders and tests).
 */

$modulesPath = dirname(__DIR__, 2).'/app/Modules';
$publicLayers = ['Contracts', 'DTOs', 'Events'];
$alsoAllowedToUsePrivateLayers = ['Database\Factories', 'Database\Seeders', 'Tests'];

$modules = array_map(basename(...), glob($modulesPath.'/*', GLOB_ONLYDIR) ?: []);

arch('shared support code never depends on a module')
    ->expect('App\Support')
    ->not->toUse('App\Modules');

foreach ($modules as $module) {
    $namespace = 'App\\Modules\\'.$module;
    $layers = array_map(basename(...), glob("{$modulesPath}/{$module}/*", GLOB_ONLYDIR) ?: []);

    foreach (array_diff($layers, $publicLayers) as $layer) {
        arch("{$module} {$layer} are private to the {$module} module")
            ->expect("{$namespace}\\{$layer}")
            ->toOnlyBeUsedIn([$namespace, ...$alsoAllowedToUsePrivateLayers]);
    }

    arch("{$module} contracts are interfaces")
        ->expect("{$namespace}\\Contracts")
        ->toBeInterfaces();

    arch("{$module} DTOs are readonly classes")
        ->expect("{$namespace}\\DTOs")
        ->classes()
        ->toBeReadonly();

    arch("{$module} enums live in Enums")
        ->expect("{$namespace}\\Enums")
        ->toBeEnums();

    arch("{$module} models extend Eloquent")
        ->expect("{$namespace}\\Models")
        ->classes()
        ->toExtend(Model::class);

    arch("{$module} controllers are resourceful")
        ->expect("{$namespace}\\Http\\Controllers")
        ->classes()
        ->toHaveSuffix('Controller')
        ->not->toHavePublicMethodsBesides(['__construct', '__invoke', 'index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'middleware']);

    arch("{$module} form requests extend FormRequest")
        ->expect("{$namespace}\\Http\\Requests")
        ->classes()
        ->toExtend(FormRequest::class)
        ->toHaveSuffix('Request');

    arch("{$module} policies are suffixed with Policy")
        ->expect("{$namespace}\\Policies")
        ->classes()
        ->toHaveSuffix('Policy');

    arch("{$module} jobs are queued")
        ->expect("{$namespace}\\Jobs")
        ->classes()
        ->toImplement(ShouldQueue::class);

    arch("{$module} providers are service providers")
        ->expect("{$namespace}\\Providers")
        ->classes()
        ->toExtend(ServiceProvider::class)
        ->toHaveSuffix('ServiceProvider');
}

test('every module service provider is registered in bootstrap/providers.php', function () use ($modulesPath): void {
    $registeredProviders = require dirname(__DIR__, 2).'/bootstrap/providers.php';

    $moduleProviders = array_map(
        fn (string $file): string => sprintf(
            'App\\Modules\\%s\\Providers\\%s',
            basename(dirname($file, 2)),
            basename($file, '.php'),
        ),
        glob($modulesPath.'/*/Providers/*ServiceProvider.php') ?: [],
    );

    expect($moduleProviders)->not->toBeEmpty()
        ->and($registeredProviders)->toContain(...$moduleProviders);
});
