<?php

declare(strict_types=1);

namespace App\Modules\Profile\Enums;

use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\Location;
use App\Modules\Profile\Models\ProfileItem;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use Illuminate\Database\Eloquent\Model;

/**
 * The lists of the professional profile (plan §4.3, P2-02, P3-15). Each has its own pages
 * under /profile/{value} (route names profile.{value}.*), kept in the owner's order.
 */
enum ProfileCollection: string
{
    case Experience = 'experience';
    case Education = 'education';
    case Skills = 'skills';
    case Projects = 'projects';
    case Certifications = 'certifications';
    case Locations = 'locations';

    /** How many items one list holds, so a list stays readable and a workspace cannot flood it. */
    public const int MAX_ITEMS = 50;

    /**
     * @return class-string<Model&ProfileItem>
     */
    public function model(): string
    {
        return match ($this) {
            self::Experience => Experience::class,
            self::Education => Education::class,
            self::Skills => Skill::class,
            self::Projects => Project::class,
            self::Certifications => Certification::class,
            self::Locations => Location::class,
        };
    }

    /**
     * The translated attribute that names an item; it is required in the main language.
     */
    public function titleAttribute(): string
    {
        return match ($this) {
            self::Experience => 'role',
            self::Education => 'degree',
            self::Skills, self::Certifications, self::Locations => 'name',
            self::Projects => 'title',
        };
    }

    /**
     * The name of one of its routes: route('profile.experience.edit', …).
     */
    public function route(string $action): string
    {
        return "profile.{$this->value}.{$action}";
    }

    /**
     * Its name in the dashboard language, for navigation and titles.
     */
    public function label(): string
    {
        return __("profile.collections.{$this->value}.title");
    }
}
