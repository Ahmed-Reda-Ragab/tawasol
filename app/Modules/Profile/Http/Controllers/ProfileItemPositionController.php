<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Profile\Actions\MoveProfileItem;
use App\Modules\Profile\Enums\ProfileCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Moves an item of a profile list one place up or down (no drag-and-drop library needed).
 * {collection} is a ProfileCollection value, anything else a 404; {item} is looked up in
 * that list through the workspace scope, so another workspace's item is a 404 too.
 */
class ProfileItemPositionController extends Controller
{
    public function update(Request $request, ProfileCollection $collection, string $item, MoveProfileItem $move): RedirectResponse
    {
        $record = $collection->model()::query()->findOrFail($item);
        Gate::authorize('update', $record);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $move->handle($record, up: $direction === 'up');

        return to_route($collection->route('index'))->with('status', __('profile.item_status.moved'));
    }
}
