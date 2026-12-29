<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Actions\DeleteTag;
use App\Modules\Crm\Actions\SaveTag;
use App\Modules\Crm\Http\Requests\SaveTagRequest;
use App\Modules\Crm\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The workspace's tags (P3-07): the list with how many leads and contacts
 * carry each one, and adding, renaming, recoloring and deleting them.
 */
class TagController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Tag::class);

        return view('tags.index', [
            'tags' => Tag::query()->withCount(['leads', 'contacts'])->orderBy('name')->get(),
            'colors' => Tag::COLORS,
        ]);
    }

    public function store(SaveTagRequest $request, SaveTag $saveTag): RedirectResponse
    {
        Gate::authorize('create', Tag::class);

        $tag = $saveTag->handle($request->name(), $request->color());

        return to_route('tags.index')->with('status', __('crm.tags.created', ['name' => $tag->name]));
    }

    public function update(SaveTagRequest $request, Tag $tag, SaveTag $saveTag): RedirectResponse
    {
        Gate::authorize('update', $tag);

        $saveTag->handle($request->name(), $request->color(), $tag);

        return to_route('tags.index')->with('status', __('crm.tags.updated', ['name' => $tag->name]));
    }

    public function destroy(Tag $tag, DeleteTag $deleteTag): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $deleteTag->handle($tag);

        return to_route('tags.index')->with('status', __('crm.tags.deleted', ['name' => $tag->name]));
    }
}
