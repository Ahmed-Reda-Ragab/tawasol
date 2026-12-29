<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a note and its entry on the timeline (P3-04). Nothing of its text is kept.
 */
final class DeleteNote
{
    public function handle(CrmNote $note): void
    {
        DB::transaction(static function () use ($note): void {
            CrmActivity::query()->where('note_id', $note->id)->delete();
            $note->delete();
        });
    }
}
