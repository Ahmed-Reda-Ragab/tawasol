<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tenancy;

use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A minimal workspace-owned model for the tenancy and media tests (table: fixture_notes).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $body
 */
#[Fillable(['body'])]
class Note extends Model implements HasMedia
{
    use BelongsToWorkspace, HasUlids, InteractsWithMedia;

    protected $table = 'fixture_notes';
}
