<?php

declare(strict_types=1);

use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Workspace\Models\WorkspaceMember;
use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Tenancy\Note;
use Tests\Fixtures\Tenancy\UnscopedNote;

/*
 * Every model whose table has a workspace_id column must use BelongsToWorkspace
 * (roadmap P0-11), so forgetting the trait fails the build instead of leaking data.
 */

/**
 * Models that hold workspace_id but are read before any workspace is current, or
 * across workspaces by platform code.
 *
 * @var array<class-string<Model>, string>
 */
const UNSCOPED_ON_PURPOSE = [
    WorkspaceMember::class => 'Memberships decide which workspace a user may enter (SetCurrentWorkspace).',
    ProductEvent::class => 'Platform analytics (P1-19): written for any workspace, or none, and read by staff across workspaces; the dashboard checklist only asks whether its own workspace recorded an event (ProductEvents::hasRecorded).',
];

/**
 * @return list<class-string<Model>>
 */
function applicationModels(): array
{
    $files = [...glob(app_path('Models/*.php')) ?: [], ...glob(app_path('Modules/*/Models/*.php')) ?: []];

    $classes = array_map(static function (string $file): string {
        $relative = str_replace([app_path().DIRECTORY_SEPARATOR, '/', '.php'], ['', '\\', ''], $file);

        return 'App\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
    }, $files);

    return array_values(array_filter(
        $classes,
        static fn (string $class): bool => is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract(),
    ));
}

/**
 * @param  list<class-string<Model>>  $models
 * @return list<class-string<Model>>
 */
function workspaceModelsWithoutScope(array $models): array
{
    return array_values(array_filter($models, static function (string $model): bool {
        $hasWorkspaceColumn = Schema::hasColumn((new $model)->getTable(), 'workspace_id');

        return $hasWorkspaceColumn
            && ! array_key_exists($model, UNSCOPED_ON_PURPOSE)
            && ! in_array(BelongsToWorkspace::class, class_uses_recursive($model), true);
    }));
}

it('finds the application\'s models', function (): void {
    expect(applicationModels())->toContain(WorkspaceMember::class);
});

it('scopes every model that holds workspace data', function (): void {
    expect(workspaceModelsWithoutScope(applicationModels()))->toBe([]);
});

it('catches a model that forgets the trait', function (): void {
    expect(workspaceModelsWithoutScope([Note::class, UnscopedNote::class]))->toBe([UnscopedNote::class]);
});
