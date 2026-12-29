<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\ModerationQueue;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;

final class EloquentModerationQueue implements ModerationQueue
{
    public function openReports(): int
    {
        return AbuseReport::query()->where('status', AbuseReportStatus::Open)->count();
    }
}
