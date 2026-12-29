<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

/**
 * An item of one of the profile's lists (experience, education, skills, projects,
 * certifications), as the list pages show it.
 */
interface ProfileItem
{
    /**
     * The item's name in the dashboard language, else in another language.
     */
    public function listTitle(): string;

    /**
     * A short second line in the dashboard language (where, when), or null.
     */
    public function listDetail(): ?string;

    /**
     * A translated attribute in the given language (the dashboard's by default), else
     * in another language that has it, else an empty string.
     */
    public function textInAnyLanguage(string $attribute, ?string $preferred = null): string;
}
