<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Two-step verification settings. The route asks for the password first
 * (password.confirm), so Fortify's enable, disable and recovery-code
 * actions it posts to are already confirmed.
 */
class SecurityController extends Controller
{
    /**
     * Fortify statuses after which the recovery codes are shown once.
     */
    private const array SHOW_RECOVERY_CODES_AFTER = [
        'two-factor-authentication-confirmed',
        'recovery-codes-generated',
    ];

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isSettingUp = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;

        return view('settings.security', [
            'user' => $user,
            'isOn' => $user->hasEnabledTwoFactorAuthentication(),
            'isSettingUp' => $isSettingUp,
            'qrCode' => $isSettingUp ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $isSettingUp ? decrypt($user->two_factor_secret) : null,
            'recoveryCodes' => in_array($request->session()->get('status'), self::SHOW_RECOVERY_CODES_AFTER, true)
                ? $user->recoveryCodes()
                : [],
        ]);
    }
}
