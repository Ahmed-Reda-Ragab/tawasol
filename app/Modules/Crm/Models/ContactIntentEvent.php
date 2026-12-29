<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\ContactIntentKind;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\ContactIntentEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A visitor's move to contact the owner outside a form, such as a click on a website's
 * WhatsApp button (P1-44). Written once, never changed; it holds no personal data.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $website_id
 * @property string|null $section_id
 * @property ContactIntentKind $kind
 * @property string $locale
 * @property string|null $ip_hash
 * @property Carbon|null $created_at
 */
#[Fillable(['website_id', 'section_id', 'kind', 'locale', 'ip_hash'])]
class ContactIntentEvent extends Model
{
    /** @use HasFactory<ContactIntentEventFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ContactIntentKind::class,
            'created_at' => 'datetime',
        ];
    }
}
