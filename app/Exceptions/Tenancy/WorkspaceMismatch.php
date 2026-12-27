<?php

declare(strict_types=1);

namespace App\Exceptions\Tenancy;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A record was about to be written into, or moved to, a workspace other than the current one.
 */
final class WorkspaceMismatch extends LogicException
{
    public static function onCreate(Model $model): self
    {
        return new self(sprintf('Cannot create %s in a workspace other than the current one.', $model::class));
    }

    public static function onMove(Model $model): self
    {
        return new self(sprintf('Cannot move %s [%s] to another workspace.', $model::class, (string) $model->getKey()));
    }
}
