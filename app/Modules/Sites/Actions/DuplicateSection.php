<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Support\Facades\DB;

/**
 * Copies a section, with its content, settings and visibility, right after the original.
 */
final class DuplicateSection
{
    public function __construct(private readonly SectionOrder $order) {}

    public function handle(PageSection $section): PageSection
    {
        return DB::transaction(function () use ($section): PageSection {
            $ids = $this->order->ids($section->page_id);

            $copy = $section->replicate();
            $copy->save();

            $this->order->save($this->order->insertAfter($ids, $copy->id, $section->id));

            return $copy->refresh();
        });
    }
}
