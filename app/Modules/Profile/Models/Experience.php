<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\ExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A role the owner held (plan §4.3, P2-02), shown live by the Experience section.
 * The end is empty while the role is current.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $role
 * @property string|null $organization
 * @property string|null $location
 * @property string|null $description
 * @property int $start_year
 * @property int $start_month
 * @property int|null $end_year
 * @property int|null $end_month
 * @property bool $is_current
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['role', 'organization', 'location', 'description', 'start_year', 'start_month', 'end_year', 'end_month', 'is_current', 'sort_order'])]
class Experience extends Model implements ProfileItem, TranslatedContent
{
    /** @use HasFactory<ExperienceFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, IsProfileItem;

    /** @var list<string> */
    public array $translatable = ['role', 'organization', 'location', 'description'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('role');
    }

    public function listDetail(): ?string
    {
        $format = LocalizedFormatter::current();
        $period = __('profile.period', [
            'start' => $this->startLabel($format),
            'end' => $this->endLabel($format) ?? __('profile.experience.present'),
        ]);

        return implode(' · ', array_filter([$this->textInAnyLanguage('organization'), $period]));
    }

    /**
     * "March 2021" in the formatter's language.
     */
    public function startLabel(LocalizedFormatter $format): string
    {
        return $format->monthYear($this->start_year, $this->start_month);
    }

    /**
     * The end month in the formatter's language, or null while the role is current.
     */
    public function endLabel(LocalizedFormatter $format): ?string
    {
        if ($this->is_current || $this->end_year === null || $this->end_month === null) {
            return null;
        }

        return $format->monthYear($this->end_year, $this->end_month);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'start_month' => 'integer',
            'end_year' => 'integer',
            'end_month' => 'integer',
            'is_current' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
