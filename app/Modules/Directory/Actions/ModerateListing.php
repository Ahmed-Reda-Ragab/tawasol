<?php

declare(strict_types=1);

namespace App\Modules\Directory\Actions;

use App\Models\User;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Platform\Contracts\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Staff take a website out of the directory, or let it back in, with a reason for the audit
 * log. The website itself stays online; suspending it is a separate step.
 */
final class ModerateListing
{
    public function __construct(private readonly AuditLog $audit) {}

    public function remove(DirectoryListing $listing, User $staff, string $reason): void
    {
        $this->change($listing, $staff, 'directory.removed', $reason, ['removed_at' => now(), 'removed_reason' => $reason]);
    }

    public function restore(DirectoryListing $listing, User $staff, string $reason): void
    {
        $this->change($listing, $staff, 'directory.restored', $reason, ['removed_at' => null, 'removed_reason' => null]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function change(DirectoryListing $listing, User $staff, string $action, string $reason, array $changes): void
    {
        DB::transaction(function () use ($listing, $staff, $action, $reason, $changes): void {
            DirectoryListing::withoutWorkspaceScope()->whereKey($listing->id)->update([...$changes, 'updated_at' => now()]);

            $this->audit->record((int) $staff->getKey(), $action, AuditLog::WEBSITE, $listing->website_id, ['category' => $listing->category], $reason);
        });
    }
}
