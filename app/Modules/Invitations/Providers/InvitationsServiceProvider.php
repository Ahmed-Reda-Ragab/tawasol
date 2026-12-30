<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Providers;

use App\Modules\Invitations\Contracts\ColleagueInvitations;
use App\Modules\Invitations\Services\InviteLinks;
use App\Modules\Invitations\Services\InvitesWorkspaceExport;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Invitations module: owners invite colleagues with a link, and both get free plan days.
 */
class InvitationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ColleagueInvitations::class, InviteLinks::class);
        $this->app->tag([InvitesWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    /**
     * Who invited the visitor, on the sign-up page. The code travels in the form, never in a cookie.
     */
    public function boot(): void
    {
        ViewFactory::composer('auth.register', static function (View $view): void {
            $code = old('colleague', request()->query('colleague'));
            $inviter = is_string($code) ? app(ColleagueInvitations::class)->inviterName($code) : null;

            $view->with([
                'colleagueCode' => $inviter !== null ? $code : null,
                'inviterName' => $inviter,
                'inviteRewardDays' => (int) config('invitations.reward_days', 14),
            ]);
        });
    }
}
