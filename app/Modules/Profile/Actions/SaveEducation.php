<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\Education;
use App\Support\Localization\Translations;

/**
 * Creates a degree or course at the end of the list, or updates one.
 */
final class SaveEducation
{
    /**
     * @param  array<string, mixed>  $input  validated SaveEducationRequest data
     */
    public function handle(Education $education, array $input): Education
    {
        foreach ($education->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $education->replaceTranslations($field, Translations::filled($values));
        }

        $education->fill([
            'start_year' => is_numeric($input['start_year'] ?? null) ? (int) $input['start_year'] : null,
            'end_year' => is_numeric($input['end_year'] ?? null) ? (int) $input['end_year'] : null,
        ]);

        if (! $education->exists) {
            $education->sort_order = Education::nextSortOrder();
        }

        $education->save();

        ProfileUpdated::dispatch($education->workspace_id);

        return $education;
    }
}
