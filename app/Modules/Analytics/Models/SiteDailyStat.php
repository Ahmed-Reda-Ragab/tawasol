<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Analytics\Models\SiteDailyStatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One public page's visits on one day, in one language (P3-11). Written by the public
 * site for any workspace (DatabaseSiteVisits, outside the workspace scope); read by the
 * owner's dashboard through the scope.
 *
 * @property int $id
 * @property string $workspace_id
 * @property string $website_id
 * @property Carbon $date a UTC day
 * @property string $page_key the page's key, "home" for a one-page website
 * @property string $locale
 * @property int $visits page views counted that day
 * @property int $unique_visitors visitors whose first view of the website that day was here
 */
#[Fillable(['website_id', 'date', 'page_key', 'locale', 'visits', 'unique_visitors'])]
class SiteDailyStat extends Model
{
    /** @use HasFactory<SiteDailyStatFactory> */
    use BelongsToWorkspace, HasFactory;

    public $timestamps = false;

    /**
     * The date column holds a day only, written the same way by the upsert and by Eloquent.
     */
    protected $dateFormat = 'Y-m-d';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'visits' => 'integer',
            'unique_visitors' => 'integer',
        ];
    }
}
