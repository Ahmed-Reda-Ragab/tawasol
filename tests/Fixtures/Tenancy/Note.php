<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tenancy;

use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A minimal workspace-owned model for the tenancy tests (table: fixture_notes).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $body
 */
#[Fillable(['body'])]
class Note extends Model
{
    use BelongsToWorkspace, HasUlids;

    protected $table = 'fixture_notes';
}
