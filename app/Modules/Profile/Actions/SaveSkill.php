<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\Skill;
use App\Support\Localization\Translations;

/**
 * Creates a skill at the end of the list, or updates one. An empty level means none.
 */
final class SaveSkill
{
    /**
     * @param  array<string, mixed>  $input  validated SaveSkillRequest data
     */
    public function handle(Skill $skill, array $input): Skill
    {
        foreach ($skill->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $skill->replaceTranslations($field, Translations::filled($values));
        }

        $skill->level = is_numeric($input['level'] ?? null) ? (int) $input['level'] : null;

        if (! $skill->exists) {
            $skill->sort_order = Skill::nextSortOrder();
        }

        $skill->save();

        ProfileUpdated::dispatch($skill->workspace_id);

        return $skill;
    }
}
