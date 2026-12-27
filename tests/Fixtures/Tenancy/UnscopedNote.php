<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tenancy;

use Illuminate\Database\Eloquent\Model;

/**
 * Test model that forgets BelongsToWorkspace: the scoped-models check must catch it.
 */
final class UnscopedNote extends Model
{
    protected $table = 'fixture_notes';
}
