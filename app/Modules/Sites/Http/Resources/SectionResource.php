<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Resources;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionMenu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A section as the editor's scripts see it (SectionJson), wrapped in "data":
 * {id, type, variant, is_visible, in_menu, sort_order, content}.
 *
 * @property PageSection $resource
 */
class SectionResource extends JsonResource
{
    /**
     * @return array{id: string, type: string, variant: string, is_visible: bool, in_menu: bool, sort_order: int, content: array<string, array<string, mixed>>}
     */
    public function toArray(Request $request): array
    {
        $section = $this->resource;

        return [
            'id' => $section->id,
            'type' => $section->type,
            'variant' => $section->variant,
            'is_visible' => $section->is_visible,
            'in_menu' => app(SectionMenu::class)->includes($section),
            'sort_order' => $section->sort_order,
            'content' => $section->content,
        ];
    }
}
