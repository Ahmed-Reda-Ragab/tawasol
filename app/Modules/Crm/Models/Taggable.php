<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * One tag on one contact or lead (P3-07). Written through the tags relations
 * of Lead and Contact, which go through this class, so the row takes the
 * current workspace like every other workspace-owned record.
 *
 * @property string $workspace_id
 * @property string $tag_id
 * @property string $taggable_type the morph alias: lead or contact
 * @property string $taggable_id
 */
class Taggable extends MorphPivot
{
    use BelongsToWorkspace;

    /** @var string */
    protected $table = 'taggables';

    /** @var bool */
    public $timestamps = false;
}
