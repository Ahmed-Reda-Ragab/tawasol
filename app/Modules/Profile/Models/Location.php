<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A place where the owner receives clients (P3-15): a clinic, an office, a branch. Shown
 * live by the Location and Working Hours section; its hours tell the appointment form
 * which days are closed (plan §7.3).
 *
 * hours is null when the location publishes no working hours. Otherwise it holds every
 * weekday (DAYS) with up to two periods, each [opens, closes] as "HH:MM", in order; a day
 * without a period is closed:
 *
 *     {"sat": [["09:00", "13:00"], ["17:00", "21:00"]], "fri": [], …}
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string|null $address
 * @property string|null $map_url
 * @property string|null $phone
 * @property array<string, mixed>|null $hours
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'address', 'map_url', 'phone', 'hours', 'sort_order'])]
class Location extends Model implements ProfileItem, TranslatedContent
{
    /** @use HasFactory<LocationFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, IsProfileItem;

    /**
     * The weekdays in the order the hours are shown (Saturday first, as weeks are read in
     * Egypt), each with its ISO-8601 number (1 Monday … 7 Sunday).
     *
     * @var array<string, int>
     */
    public const array DAYS = ['sat' => 6, 'sun' => 7, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5];

    /** How many opening periods one day may have (a morning and an evening shift). */
    public const int MAX_PERIODS = 2;

    /** @var list<string> */
    public array $translatable = ['name', 'address'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('name');
    }

    public function listDetail(): ?string
    {
        $address = $this->textInAnyLanguage('address');

        return $address !== '' ? $address : $this->phone;
    }

    /**
     * Every weekday's periods, cleaned, or null when the location publishes no hours.
     *
     * @return array<string, list<array{0: string, 1: string}>>|null
     */
    public function weekHours(): ?array
    {
        return self::normalizeHours($this->hours);
    }

    /**
     * The ISO weekdays (1 Monday … 7 Sunday) with at least one period, or null when the
     * location publishes no hours.
     *
     * @return list<int>|null
     */
    public function openWeekdays(): ?array
    {
        $week = $this->weekHours();

        if ($week === null) {
            return null;
        }

        $open = [];

        foreach ($week as $day => $periods) {
            if ($periods !== []) {
                $open[] = self::DAYS[$day];
            }
        }

        sort($open);

        return $open;
    }

    /**
     * Stored hours read back strictly: every weekday, its well-formed periods only.
     *
     * @return array<string, list<array{0: string, 1: string}>>|null
     */
    public static function normalizeHours(mixed $hours): ?array
    {
        if (! is_array($hours)) {
            return null;
        }

        $week = [];

        foreach (array_keys(self::DAYS) as $day) {
            $periods = [];

            foreach (is_array($hours[$day] ?? null) ? $hours[$day] : [] as $period) {
                $opens = is_array($period) ? ($period[0] ?? null) : null;
                $closes = is_array($period) ? ($period[1] ?? null) : null;

                if (is_string($opens) && is_string($closes) && self::isTime($opens) && self::isTime($closes) && $opens < $closes) {
                    $periods[] = [$opens, $closes];
                }
            }

            $week[$day] = array_slice($periods, 0, self::MAX_PERIODS);
        }

        return $week;
    }

    /**
     * Whether the text is a time of day as "HH:MM", 00:00 to 23:59.
     */
    public static function isTime(string $time): bool
    {
        return preg_match('/\A([01]\d|2[0-3]):[0-5]\d\z/', $time) === 1;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'array',
            'sort_order' => 'integer',
        ];
    }
}
