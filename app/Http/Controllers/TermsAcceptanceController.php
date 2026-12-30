<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Agreeing to a new version of the terms (Q16, EnsureTermsAccepted). The version and the time
 * are kept on the account, as at sign-up; then the user goes on to the page they wanted.
 */
class TermsAcceptanceController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $user->hasAcceptedCurrentTerms() ? to_route('dashboard') : view('legal.acceptance', ['version' => config('legal.version')]);
    }

    /**
     * The version agreed to is the one the page showed: if it changed meanwhile, they are asked again.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array{terms: string, version: string} $validated */
        $validated = $request->validate([
            'terms' => ['accepted'],
            'version' => ['required', 'string', 'in:'.config('legal.version')],
        ], [
            'terms.accepted' => __('legal.acceptance.required'),
            'version.in' => __('legal.acceptance.changed_again'),
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => $validated['version']])->save();

        return redirect()->intended(route('dashboard'));
    }
}
