<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\LeadFilterChoices;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The pipeline board (P3-02): a column per status, with the leads list's
 * filters except the status. Cards move by native drag and drop or by each
 * card's "Move to" control, both through LeadController@update. Each column
 * shows its most recently moved leads first, up to a limit, and links to the
 * full list of that status.
 */
class LeadBoardController extends Controller
{
    public const int COLUMN_LIMIT = 50;

    public function index(Request $request, LeadFilterChoices $choices, CurrentWorkspace $workspace): View
    {
        Gate::authorize('viewAny', Lead::class);

        ['filters' => $filters, 'websites' => $websiteNames, 'forms' => $formNames, 'services' => $serviceNames, 'tags' => $tags] = $choices->read($request);

        $filtered = $filters->apply(Lead::query());

        /** @var array<string, int> $counts */
        $counts = (clone $filtered)->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();

        $columns = [];

        foreach (LeadStatus::cases() as $status) {
            $columns[$status->value] = (clone $filtered)
                ->where('status', $status)
                ->with([
                    'contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed(),
                    'contact.tags',
                    'tags',
                ])
                ->orderByRaw('coalesce(status_changed_at, created_at) desc')
                ->orderByDesc('id')
                ->limit(self::COLUMN_LIMIT)
                ->get();
        }

        return view('leads.board', [
            'statuses' => LeadStatus::cases(),
            'columns' => $columns,
            'statusCounts' => $counts,
            'hasLeads' => $filters->narrowsBesidesStatus() ? Lead::query()->exists() : array_sum($counts) > 0,
            'filters' => $filters,
            'websiteNames' => $websiteNames,
            'formNames' => $formNames,
            'serviceNames' => $serviceNames,
            'tags' => $tags,
            'currency' => $workspace->require()->currency,
            'format' => LocalizedFormatter::current(),
            'columnLimit' => self::COLUMN_LIMIT,
        ]);
    }
}
