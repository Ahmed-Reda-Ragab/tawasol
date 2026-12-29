<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Modules\Sites\Enums\SectionChange;
use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One change to a website's sections, kept so the editor can undo it (P2-01).
 * SectionHistory writes them and keeps the newest few per website; UndoSectionChange
 * takes back the newest and deletes it. Ordered by id (ULIDs grow with time).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property string $page_id
 * @property string $section_id
 * @property SectionChange $change
 * @property array<string, mixed>|null $state the section before the change (edits, visibility, delete)
 * @property list<string>|null $page_order the page's section ids before the change (move, add, copy, delete)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['section_id', 'change', 'state', 'page_order'])]
class SectionRevision extends Model
{
    use BelongsToWorkspace, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change' => SectionChange::class,
            'state' => 'array',
            'page_order' => 'array',
        ];
    }
}
