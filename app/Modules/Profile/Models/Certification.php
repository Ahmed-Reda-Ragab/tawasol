<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\CertificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A certificate the owner earned (plan §4.3, P2-02), shown live by the
 * Certifications section, with a link to check it when there is one.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string|null $issuer
 * @property int|null $issued_year
 * @property int|null $issued_month
 * @property int|null $expiry_year
 * @property int|null $expiry_month
 * @property string|null $credential_url
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'issuer', 'issued_year', 'issued_month', 'expiry_year', 'expiry_month', 'credential_url', 'sort_order'])]
class Certification extends Model implements ProfileItem, TranslatedContent
{
    /** @use HasFactory<CertificationFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, IsProfileItem;

    /** @var list<string> */
    public array $translatable = ['name', 'issuer'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('name');
    }

    public function listDetail(): ?string
    {
        return implode(' · ', array_filter([$this->textInAnyLanguage('issuer'), $this->issuedLabel(LocalizedFormatter::current())])) ?: null;
    }

    /**
     * The month it was issued in the formatter's language, or null when not given.
     */
    public function issuedLabel(LocalizedFormatter $format): ?string
    {
        return $this->issued_year === null || $this->issued_month === null ? null : $format->monthYear($this->issued_year, $this->issued_month);
    }

    /**
     * The month it expires in the formatter's language, or null when it does not.
     */
    public function expiryLabel(LocalizedFormatter $format): ?string
    {
        return $this->expiry_year === null || $this->expiry_month === null ? null : $format->monthYear($this->expiry_year, $this->expiry_month);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_year' => 'integer',
            'issued_month' => 'integer',
            'expiry_year' => 'integer',
            'expiry_month' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
