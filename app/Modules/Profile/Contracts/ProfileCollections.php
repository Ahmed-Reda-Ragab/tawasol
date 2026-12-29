<?php

declare(strict_types=1);

namespace App\Modules\Profile\Contracts;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\CertificationCard;
use App\Modules\Profile\DTOs\EducationCard;
use App\Modules\Profile\DTOs\ExperienceCard;
use App\Modules\Profile\DTOs\LocationCard;
use App\Modules\Profile\DTOs\ProfileItemChoice;
use App\Modules\Profile\DTOs\ProjectCard;
use App\Modules\Profile\DTOs\SkillCard;

/**
 * Read access to the current workspace's profile lists (plan §4.3, P2-02) and locations
 * (P3-15), for other modules (Sites).
 *
 * Every list is in the owner's order. An item whose name is not written in the given
 * language is left out, so a website never mixes languages. With $ids, only those items
 * (still in the owner's order); with $limit, at most that many.
 */
interface ProfileCollections
{
    public const string EXPERIENCE = 'experience';

    public const string EDUCATION = 'education';

    public const string SKILLS = 'skills';

    public const string PROJECTS = 'projects';

    public const string CERTIFICATIONS = 'certifications';

    public const string LOCATIONS = 'locations';

    /**
     * @param  list<string>|null  $ids
     * @return list<ExperienceCard>
     */
    public function experience(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * @param  list<string>|null  $ids
     * @return list<EducationCard>
     */
    public function education(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * @param  list<string>|null  $ids
     * @return list<SkillCard>
     */
    public function skills(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * @param  list<string>|null  $ids
     * @return list<ProjectCard>
     */
    public function projects(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * @param  list<string>|null  $ids
     * @return list<CertificationCard>
     */
    public function certifications(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * @param  list<string>|null  $ids
     * @return list<LocationCard>
     */
    public function locations(Locale $locale, ?array $ids = null, ?int $limit = null): array;

    /**
     * The ISO weekdays (1 Monday … 7 Sunday) on which at least one location is open, read
     * from the locations that publish working hours; null when none does, so no day is
     * known to be closed (the appointment form, plan §7.3).
     *
     * @return list<int>|null
     */
    public function openWeekdays(): ?array;

    /**
     * Every item of one list (one of the constants above), in the owner's order, named in
     * the given language or else in another one, for an editor that lets the owner pick
     * items. An unknown list has none.
     *
     * @return list<ProfileItemChoice>
     */
    public function choices(string $collection, Locale $locale): array;
}
