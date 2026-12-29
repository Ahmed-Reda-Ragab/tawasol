<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Modules\Workspace\DTOs\WorkspaceSummary;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentWorkspaceDirectory implements WorkspaceDirectory
{
    public function count(): int
    {
        return Workspace::query()->count();
    }

    public function search(?string $term, int $perPage = 25): LengthAwarePaginator
    {
        $term = trim((string) $term);

        return Workspace::query()
            ->with('owner')
            ->withCount('members')
            ->when($term !== '', static fn (Builder $query): Builder => $query->where(
                static fn (Builder $matches): Builder => $matches
                    ->whereLike('name', "%{$term}%")
                    ->orWhereHas('owner', static fn (Builder $owner): Builder => $owner->whereLike('email', "%{$term}%")),
            ))
            ->latest()
            ->paginate($perPage)
            ->withQueryString()
            ->through(static fn (Workspace $workspace): WorkspaceSummary => new WorkspaceSummary(
                id: $workspace->id,
                name: $workspace->name,
                ownerName: $workspace->owner->name,
                ownerEmail: $workspace->owner->email,
                membersCount: (int) $workspace->getAttribute('members_count'),
                defaultLocale: $workspace->default_locale,
                createdAt: CarbonImmutable::instance($workspace->created_at ?? now()),
                beta: $workspace->beta_joined_at !== null,
            ));
    }
}
