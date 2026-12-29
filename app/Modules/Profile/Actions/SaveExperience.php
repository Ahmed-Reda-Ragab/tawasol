<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\Experience;
use App\Support\Localization\Translations;

/**
 * Creates a role at the end of the list, or updates one. A current role has no end.
 */
final class SaveExperience
{
    /**
     * @param  array<string, mixed>  $input  validated SaveExperienceRequest data
     */
    public function handle(Experience $experience, array $input): Experience
    {
        foreach ($experience->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $experience->replaceTranslations($field, Translations::filled($values));
        }

        $isCurrent = (bool) ($input['is_current'] ?? false);

        $experience->fill([
            'start_year' => (int) $input['start_year'],
            'start_month' => (int) $input['start_month'],
            'is_current' => $isCurrent,
            'end_year' => $isCurrent ? null : (int) $input['end_year'],
            'end_month' => $isCurrent ? null : (int) $input['end_month'],
        ]);

        if (! $experience->exists) {
            $experience->sort_order = Experience::nextSortOrder();
        }

        $experience->save();

        ProfileUpdated::dispatch($experience->workspace_id);

        return $experience;
    }
}
