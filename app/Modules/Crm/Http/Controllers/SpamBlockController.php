<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\BlockSender;
use App\Modules\Crm\Http\Requests\StoreSpamBlockRequest;
use App\Modules\Crm\Models\SpamBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The block list (P3-08): block the email or the IP of a held submission, or an email
 * typed in, and unblock it again. Blocking holds that sender's next submissions in the
 * spam folder; what is already there stays.
 */
class SpamBlockController extends Controller
{
    public function store(StoreSpamBlockRequest $request, BlockSender $block): RedirectResponse
    {
        Gate::authorize('create', SpamBlock::class);

        /** @var User $member */
        $member = $request->user();
        $entry = $block->handle($request->type(), (string) $request->blockedValue(), $member);

        return to_route('spam.index')->with('status', __('crm.spam.blocked', ['value' => $entry->displayValue()]));
    }

    public function destroy(SpamBlock $spamBlock): RedirectResponse
    {
        Gate::authorize('delete', $spamBlock);

        $spamBlock->delete();

        return to_route('spam.index')->with('status', __('crm.spam.unblocked', ['value' => $spamBlock->displayValue()]));
    }
}
