<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\CertificationCard;
use App\Modules\Profile\DTOs\EducationCard;
use App\Modules\Profile\DTOs\ExperienceCard;
use App\Modules\Profile\DTOs\LocationCard;
use App\Modules\Profile\DTOs\OpeningDay;
use App\Modules\Profile\DTOs\ProfileImage;
use App\Modules\Profile\DTOs\ProfileItemChoice;
use App\Modules\Profile\DTOs\ProjectCard;
use App\Modules\Profile\DTOs\SkillCard;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\Location;
use App\Modules\Profile\Models\ProfileItem;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Phone\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One query per list, through the workspace scope; a project's images come with it
 * (eager loaded), so a page of projects costs two queries. Only conversion URLs are
 * given out: originals stay private (ADR-008).
 */
final class EloquentProfileCollections implements ProfileCollections
{
    public function experience(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $format = new LocalizedFormatter($locale);
        $language = $locale->value;

        /** @var list<Experience> $items */
        $items = $this->read(Experience::query(), 'role', $language, $ids, $limit);

        return array_map(static fn (Experience $item): ExperienceCard => new ExperienceCard(
            id: $item->id,
            role: (string) $item->textIn('role', $language),
            organization: $item->textIn('organization', $language),
            location: $item->textIn('location', $language),
            description: $item->textIn('description', $language),
            startYear: $item->start_year,
            startMonth: $item->start_month,
            endYear: $item->is_current ? null : $item->end_year,
            endMonth: $item->is_current ? null : $item->end_month,
            isCurrent: $item->is_current,
            start: $item->startLabel($format),
            end: $item->endLabel($format),
        ), $items);
    }

    public function education(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $language = $locale->value;

        /** @var list<Education> $items */
        $items = $this->read(Education::query(), 'degree', $language, $ids, $limit);

        return array_map(static fn (Education $item): EducationCard => new EducationCard(
            id: $item->id,
            degree: (string) $item->textIn('degree', $language),
            institution: $item->textIn('institution', $language),
            field: $item->textIn('field', $language),
            description: $item->textIn('description', $language),
            startYear: $item->start_year,
            endYear: $item->end_year,
        ), $items);
    }

    public function skills(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $language = $locale->value;

        /** @var list<Skill> $items */
        $items = $this->read(Skill::query(), 'name', $language, $ids, $limit);

        return array_map(static fn (Skill $item): SkillCard => new SkillCard(
            id: $item->id,
            name: (string) $item->textIn('name', $language),
            level: $item->level,
            group: $item->textIn('group', $language),
            maxLevel: Skill::MAX_LEVEL,
        ), $items);
    }

    public function projects(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $language = $locale->value;

        /** @var list<Project> $items */
        $items = $this->read(Project::query()->with('media'), 'title', $language, $ids, $limit);

        return array_map(fn (Project $item): ProjectCard => new ProjectCard(
            id: $item->id,
            title: (string) $item->textIn('title', $language),
            summary: $item->textIn('summary', $language),
            role: $item->textIn('role', $language),
            link: $item->link,
            year: $item->year,
            cover: $this->imageOf($item->getFirstMedia(Project::COVER)),
            images: array_values(array_filter(array_map(
                $this->imageOf(...),
                $item->getMedia(Project::IMAGES)->all(),
            ))),
        ), $items);
    }

    public function certifications(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $format = new LocalizedFormatter($locale);
        $language = $locale->value;
        $month = static fn (?int $year, ?int $month): ?string => $year === null || $month === null ? null : sprintf('%04d-%02d', $year, $month);

        /** @var list<Certification> $items */
        $items = $this->read(Certification::query(), 'name', $language, $ids, $limit);

        return array_map(static fn (Certification $item): CertificationCard => new CertificationCard(
            id: $item->id,
            name: (string) $item->textIn('name', $language),
            issuer: $item->textIn('issuer', $language),
            issued: $item->issuedLabel($format),
            issuedDate: $month($item->issued_year, $item->issued_month),
            expires: $item->expiryLabel($format),
            expiryDate: $month($item->expiry_year, $item->expiry_month),
            credentialUrl: $item->credential_url,
        ), $items);
    }

    public function locations(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $format = new LocalizedFormatter($locale);
        $language = $locale->value;
        $region = (string) config('crm.phone_region', 'EG');

        /** @var list<Location> $items */
        $items = $this->read(Location::query(), 'name', $language, $ids, $limit);

        return array_map(fn (Location $item): LocationCard => new LocationCard(
            id: $item->id,
            name: (string) $item->textIn('name', $language),
            address: $item->textIn('address', $language),
            mapUrl: $item->map_url,
            phone: $item->phone,
            phoneDisplay: $item->phone !== null ? (PhoneNumber::forDisplay($item->phone, $region) ?? $item->phone) : null,
            hours: $this->openingDays($item->weekHours(), $format),
        ), $items);
    }

    public function openWeekdays(): ?array
    {
        $open = null;

        foreach (Location::query()->whereNotNull('hours')->get() as $location) {
            $days = $location->openWeekdays();

            if ($days !== null) {
                $open = array_values(array_unique([...($open ?? []), ...$days]));
            }
        }

        if ($open !== null) {
            sort($open);
        }

        return $open;
    }

    public function choices(string $collection, Locale $locale): array
    {
        $list = ProfileCollection::tryFrom($collection);

        if ($list === null) {
            return [];
        }

        /** @var Collection<int, Model&ProfileItem> $items */
        $items = $list->model()::query()->orderBy('sort_order')->orderBy('created_at')->get();

        return $items
            ->map(static fn (Model&ProfileItem $item): ProfileItemChoice => new ProfileItemChoice(
                id: (string) $item->getKey(),
                label: $item->textInAnyLanguage($list->titleAttribute(), $locale->value),
                detail: $item->listDetail(),
            ))
            ->values()
            ->all();
    }

    /**
     * The list's items named in the language, in the owner's order, picked and limited.
     *
     * @template TModel of Experience|Education|Skill|Project|Certification|Location
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>|null  $ids
     * @return list<TModel>
     */
    private function read(Builder $query, string $titleAttribute, string $language, ?array $ids, ?int $limit): array
    {
        $items = $query
            ->when($ids !== null, static fn (Builder $query): Builder => $query->whereKey($ids ?? []))
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get()
            ->filter(static fn (Experience|Education|Skill|Project|Certification|Location $item): bool => $item->textIn($titleAttribute, $language) !== null)
            ->values();

        return array_values(($limit !== null ? $items->take(max($limit, 0)) : $items)->all());
    }

    /**
     * Every weekday with its periods written out in the formatter's language; none without hours.
     *
     * @param  array<string, list<array{0: string, 1: string}>>|null  $week
     * @return list<OpeningDay>
     */
    private function openingDays(?array $week, LocalizedFormatter $format): array
    {
        if ($week === null) {
            return [];
        }

        $language = $format->locale()->value;
        $days = [];

        foreach (Location::DAYS as $day => $isoDay) {
            $periods = $week[$day] ?? [];
            $text = $periods === []
                ? (string) __('profile.locations.closed', [], $language)
                : implode(' · ', array_map(
                    static fn (array $period): string => $format->timeOfDay($period[0]).' – '.$format->timeOfDay($period[1]),
                    $periods,
                ));

            $days[] = new OpeningDay($day, $isoDay, (string) __("profile.locations.days.{$day}", [], $language), $periods, $text);
        }

        return $days;
    }

    /**
     * Null when the image has no conversion yet or its size was never recorded.
     */
    private function imageOf(?Media $media): ?ProfileImage
    {
        if ($media === null) {
            return null;
        }

        $width = (int) $media->getCustomProperty('width');
        $height = (int) $media->getCustomProperty('height');

        if ($width < 1 || $height < 1) {
            return null;
        }

        /** @var array<string, array{url: string, width: int, height: int}> $renditions */
        $renditions = [];

        foreach (Project::IMAGE_WIDTHS as $conversion => $maxWidth) {
            if ($media->hasGeneratedConversion($conversion)) {
                $size = Fit::Max->calculateSize($width, $height, $maxWidth);
                $renditions[$conversion] = ['url' => $media->getUrl($conversion), 'width' => $size->width, 'height' => $size->height];
            }
        }

        if ($renditions === []) {
            return null;
        }

        $largest = end($renditions);
        $src = $renditions['md'] ?? $largest;
        $srcset = collect($renditions)
            ->unique('width')
            ->map(static fn (array $rendition): string => $rendition['url'].' '.$rendition['width'].'w')
            ->implode(', ');

        return new ProfileImage((string) $media->uuid, $src['url'], $srcset, $src['width'], $src['height'], $largest['url']);
    }
}
