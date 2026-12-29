<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Enums\FeedbackCategory;
use App\Modules\Platform\Models\Feedback;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * What owners sent with the feedback button (P2-16), across every workspace, newest first,
 * filtered by category. Staff only; owners never read feedback back.
 */
class FeedbackController extends Controller
{
    public const string ALL = 'all';

    public function index(Request $request, WorkspaceResolver $workspaces): View
    {
        $category = FeedbackCategory::tryFrom($request->string('category')->toString());

        $feedback = Feedback::withoutWorkspaceScope()
            ->with('user')
            ->when($category !== null, static fn (Builder $query): Builder => $query->where('category', $category))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $workspaceNames = [];

        foreach (array_unique($feedback->getCollection()->pluck('workspace_id')->all()) as $workspaceId) {
            $workspace = is_string($workspaceId) ? $workspaces->find($workspaceId) : null;

            if ($workspace instanceof WorkspaceContext) {
                $workspaceNames[$workspace->id] = $workspace->name;
            }
        }

        return view('admin.feedback.index', [
            'feedback' => $feedback,
            'workspaceNames' => $workspaceNames,
            'filter' => $category->value ?? self::ALL,
            'categories' => FeedbackCategory::options(),
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
