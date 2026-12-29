<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;

/**
 * A label the owner puts on contacts and leads (P3-07), such as "VIP" or
 * "Referral". Tags belong to the workspace; deleting one removes it from
 * every record it was on.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name unique inside the workspace, compared without case
 * @property string $color one of COLORS, a dashboard badge color
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Lead> $leads
 * @property-read Collection<int, Contact> $contacts
 */
#[Fillable(['name', 'color'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /** The badge colors a tag can take (<x-ui.badge>); the first is the default. */
    public const array COLORS = ['stone', 'brand', 'green', 'amber', 'red', 'blue'];

    public const int NAME_MAX_LENGTH = 40;

    /** @var array<string, string> */
    protected $attributes = [
        'color' => 'stone',
    ];

    /**
     * @return MorphToMany<Lead, $this, Taggable>
     */
    public function leads(): MorphToMany
    {
        return $this->morphedByMany(Lead::class, 'taggable')->using(Taggable::class);
    }

    /**
     * @return MorphToMany<Contact, $this, Taggable>
     */
    public function contacts(): MorphToMany
    {
        return $this->morphedByMany(Contact::class, 'taggable')->using(Taggable::class);
    }
}
