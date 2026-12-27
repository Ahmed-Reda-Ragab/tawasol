<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Models\Service;
use Illuminate\Support\Facades\DB;

/**
 * Moves a service one place up or down, then renumbers the whole list 1…n so
 * the order stays strict even after deletions.
 */
final class MoveService
{
    public function handle(Service $service, bool $up): void
    {
        DB::transaction(function () use ($service, $up): void {
            $ids = Service::query()->ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($service->id, $ids, true);
            $to = $up ? $from - 1 : $from + 1;

            if ($from === false || ! array_key_exists($to, $ids)) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $id) {
                Service::query()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        ServiceCatalogChanged::dispatch($service->workspace_id);
    }
}
