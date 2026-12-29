<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The professional profile in the workspace export (P3-13): profile.json holds
 * the profile with every language and each of its lists in the owner's order.
 */
final class ProfileWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{profile: array<string, mixed>}
     */
    public function export(): array
    {
        $profile = ProfessionalProfile::query()->oldest('id')->first();
        $lists = [];

        foreach (ProfileCollection::cases() as $collection) {
            $lists[$collection->value] = $collection->model()::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (Model $item): array => self::row($item))
                ->all();
        }

        return ['profile' => ['profile' => $profile === null ? null : self::row($profile)] + $lists];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Model $model): array
    {
        return Arr::except($model->attributesToArray(), ['workspace_id']);
    }
}
