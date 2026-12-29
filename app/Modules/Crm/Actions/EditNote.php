<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\CrmNote;

/**
 * Changes a note's text (P3-04). Its timeline entry keeps its place and time;
 * the note shows that it was edited.
 */
final class EditNote
{
    public function handle(CrmNote $note, string $body): void
    {
        $note->update(['body' => trim($body)]);
    }
}
