<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\ReceiptCounter;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;

/**
 * Receipt numbers (S16-04): {prefix}-{year}-{000123}, in sequence per calendar year in the
 * app timezone. The year's counter is read under a row lock, so two payments confirmed at
 * the same moment never share a number and none is skipped.
 */
final class Receipts
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    public function next(CarbonInterface $paidAt): string
    {
        $year = (int) $paidAt->copy()->setTimezone((string) $this->config->get('app.timezone', 'UTC'))->year;

        $number = DB::transaction(static function () use ($year): int {
            ReceiptCounter::query()->insertOrIgnore(['year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);

            $counter = ReceiptCounter::query()->whereKey($year)->lockForUpdate()->firstOrFail();
            $counter->last_number++;
            $counter->save();

            return $counter->last_number;
        });

        return sprintf('%s-%d-%06d', (string) $this->config->get('billing.receipt_prefix', 'TW'), $year, $number);
    }
}
