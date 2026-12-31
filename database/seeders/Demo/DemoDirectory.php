<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Directory\Actions\JoinDirectory;
use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Sites\Models\Website;

/**
 * Puts a demo website in the professionals directory, marked as a demo so production never
 * shows it. Runs inside the website's workspace.
 */
final class DemoDirectory
{
    public function __construct(
        private readonly JoinDirectory $join,
        private readonly DirectoryCatalog $catalog,
    ) {}

    public function add(Website $website): void
    {
        $category = match ($website->preset_key) {
            'freelancer' => 'design',
            'portfolio' => 'photography',
            'cv' => 'development',
            default => $this->catalog->suggestedFor($website->preset_key) ?? 'other',
        };

        $this->join->handle($website->id, new DirectoryChoice($category, 'cairo', worksOnline: $category !== 'medicine'))
            ->forceFill(['is_demo' => true])
            ->save();
    }
}
