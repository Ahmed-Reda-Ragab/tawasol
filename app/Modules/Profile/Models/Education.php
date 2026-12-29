<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\EducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A degree or course the owner studied (plan §4.3, P2-02), shown live by the
 * Education section. Both years are optional.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $degree
 * @property string|null $institution
 * @property string|null $field
 * @property string|null $description
 * @property int|null $start_year
 * @property int|null $end_year
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['degree', 'institution', 'field', 'description', 'start_year', 'end_year', 'sort_order'])]
class Education extends Model implements ProfileItem, TranslatedContent
{
    /** @use HasFactory<EducationFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, IsProfileItem;

    /** @var list<string> */
    public array $translatable = ['degree', 'institution', 'field', 'description'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('degree');
    }

    public function listDetail(): ?string
    {
        $years = $this->years();

        return implode(' · ', array_filter([$this->textInAnyLanguage('institution'), $years])) ?: null;
    }

    /**
     * "2015 – 2019", "2019" or null, with Western digits in every language.
     */
    public function years(): ?string
    {
        if ($this->start_year !== null && $this->end_year !== null && $this->start_year !== $this->end_year) {
            return __('profile.period', ['start' => $this->start_year, 'end' => $this->end_year]);
        }

        $year = $this->end_year ?? $this->start_year;

        return $year === null ? null : (string) $year;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
