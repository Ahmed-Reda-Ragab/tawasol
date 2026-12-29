<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Something the owner is good at (plan §4.3, P2-02), shown live by the Skills
 * section. The level (1 to 5) and the group are optional.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property int|null $level
 * @property string|null $group
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'level', 'group', 'sort_order'])]
class Skill extends Model implements ProfileItem, TranslatedContent
{
    /** @use HasFactory<SkillFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, IsProfileItem;

    public const int MAX_LEVEL = 5;

    /** @var list<string> */
    public array $translatable = ['name', 'group'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('name');
    }

    public function listDetail(): ?string
    {
        $level = $this->level === null ? null : __('profile.skills.level_of', ['level' => $this->level, 'max' => self::MAX_LEVEL]);

        return implode(' · ', array_filter([$this->textInAnyLanguage('group'), $level])) ?: null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
