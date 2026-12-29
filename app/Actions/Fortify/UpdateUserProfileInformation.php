<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Enums\Locale;
use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

/**
 * Saves the account settings form: name, email, dashboard language and timezone.
 * A new email address must be verified again, and the old one is told of the change.
 */
class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        // Same normalization Fortify applies at registration (fortify.lowercase_usernames).
        $input['email'] = Str::lower(trim((string) ($input['email'] ?? '')));

        /** @var array{name: string, email: string, locale: string, timezone: string} $validated */
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'locale' => ['required', Rule::enum(Locale::class)],
            'timezone' => ['required', 'timezone:all'],
        ])->validate();

        $previousEmail = $user->email;
        $emailChanged = $validated['email'] !== $previousEmail;

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'locale' => $validated['locale'],
            'timezone' => $validated['timezone'],
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            Notification::route('mail', $previousEmail)->notify(
                (new AccountSecurityNotice(AccountSecurityNotice::EMAIL_CHANGED, ['email' => $validated['email']]))->locale($user->preferredLocale()),
            );
        }
    }
}
