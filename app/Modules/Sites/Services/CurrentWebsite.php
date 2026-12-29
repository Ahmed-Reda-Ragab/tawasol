<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The website the owner is working on (P4-08), remembered in their session for each
 * workspace: chosen in the shell's website switcher, or the last website page opened.
 * Without one (or when it was deleted), the most recently changed website.
 */
final class CurrentWebsite
{
    public const string SESSION_KEY = 'current_website';

    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly Request $request,
    ) {}

    public function remember(Website $website): void
    {
        if ($this->request->hasSession()) {
            $this->request->session()->put($this->key(), $website->id);
        }
    }

    /**
     * The remembered website among these (the workspace's websites), else the most recently changed.
     *
     * @param  Collection<int, Website>  $websites
     */
    public function pick(Collection $websites): ?Website
    {
        $id = $this->request->hasSession() ? $this->request->session()->get($this->key()) : null;

        return $websites->firstWhere('id', $id) ?? $websites->sortByDesc('updated_at')->first();
    }

    private function key(): string
    {
        return self::SESSION_KEY.'.'.$this->current->require()->id;
    }
}
