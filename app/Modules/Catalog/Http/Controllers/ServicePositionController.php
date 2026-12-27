<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\MoveService;
use App\Modules\Catalog\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Moves a service one place up or down in the list (no drag-and-drop library needed).
 */
class ServicePositionController extends Controller
{
    public function update(Request $request, Service $service, MoveService $move): RedirectResponse
    {
        Gate::authorize('update', $service);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $move->handle($service, up: $direction === 'up');

        return to_route('services.index')->with('status', __('services.status.moved'));
    }
}
