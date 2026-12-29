<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Tag;
use Illuminate\Support\Str;

/**
 * Creates a tag, or renames and recolors one (P3-07). A renamed tag stays on
 * every contact and lead it was on.
 */
final class SaveTag
{
    public function handle(string $name, ?string $color = null, ?Tag $tag = null): Tag
    {
        $tag ??= new Tag;
        $tag->name = Str::squish($name);
        $tag->color = in_array($color, Tag::COLORS, true) ? $color : ($tag->color ?? Tag::COLORS[0]);
        $tag->save();

        return $tag;
    }
}
