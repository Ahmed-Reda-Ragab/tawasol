<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Actions\DeleteBetaInvite;
use App\Modules\Platform\Actions\SaveBetaInvite;
use App\Modules\Platform\Enums\BetaMode;
use App\Modules\Platform\Http\Requests\SaveBetaInviteRequest;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Services\AuditTrail;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Beta invite codes (P2-16), for staff: the list (newest first, with uses, expiry and
 * note), create, change and withdraw. Every change goes to the audit log.
 */
class BetaInviteController extends Controller
{
    public function index(): View
    {
        return view('admin.invites.index', [
            'invites' => BetaInvite::query()->with(['creator', 'waitlistEntry'])->latest()->latest('id')->paginate(25),
            'mode' => BetaMode::configured(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function create(): View
    {
        return view('admin.invites.form', ['invite' => new BetaInvite]);
    }

    public function store(SaveBetaInviteRequest $request, SaveBetaInvite $save): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();
        /** @var array{code?: string|null, max_uses: int|string, expires_on?: string|null, note?: string|null} $input */
        $input = $request->validated();

        $invite = $save->handle(new BetaInvite, $input, $staff);

        return to_route('admin.invites.index')->with('status', __('beta.invites.added', ['code' => $invite->code]));
    }

    public function edit(BetaInvite $invite, AuditTrail $audit): View
    {
        return view('admin.invites.form', [
            'invite' => $invite,
            'history' => $audit->of(AuditTrail::BETA_INVITE, $invite->id),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(SaveBetaInviteRequest $request, BetaInvite $invite, SaveBetaInvite $save): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();
        /** @var array{code?: string|null, max_uses: int|string, expires_on?: string|null, note?: string|null} $input */
        $input = $request->validated();

        $save->handle($invite, $input, $staff);

        return to_route('admin.invites.index')->with('status', __('beta.invites.updated', ['code' => $invite->code]));
    }

    public function destroy(Request $request, BetaInvite $invite, DeleteBetaInvite $delete): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();

        $delete->handle($invite, $staff);

        return to_route('admin.invites.index')->with('status', __('beta.invites.deleted', ['code' => $invite->code]));
    }
}
