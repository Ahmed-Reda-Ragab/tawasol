<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Exceptions\Tenancy\WorkspaceMismatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The security boundary for workspace-owned models (plan §12.5).
 *
 * - Every query is limited to the current workspace; with none, it throws.
 * - workspace_id is filled from the current workspace on create; a different
 *   value is refused, and a record can never move to another workspace.
 * - Route model binding goes through the scoped query, so another workspace's
 *   id is a 404.
 *
 * Controllers never filter by workspace_id by hand and never accept it from a request.
 *
 * @mixin Model
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(static function (Model $model): void {
            $current = app(CurrentWorkspace::class)->id();
            $given = $model->getAttribute('workspace_id');

            if ($given !== null && $given !== $current) {
                throw WorkspaceMismatch::onCreate($model);
            }

            $model->setAttribute('workspace_id', $current);
        });

        static::updating(static function (Model $model): void {
            if ($model->isDirty('workspace_id')) {
                throw WorkspaceMismatch::onMove($model);
            }
        });
    }

    /**
     * Reads across all workspaces. Platform admin and system code only; from P1-20
     * every admin use is written to the audit log.
     *
     * @return Builder<static>
     */
    public static function withoutWorkspaceScope(): Builder
    {
        return static::query()->withoutGlobalScope(WorkspaceScope::class);
    }
}
