<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\FailedPasswordResetLinkRequestResponse;
use App\Http\Responses\VerifyEmailResponse;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Wires Fortify (ADR-002): the actions that create and update users and the
 * login rate limits. Fortify owns the auth routes; our Blade views render them.
 * Auth emails are built here from lang/{ar,en}/mail.php, in the recipient's language.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponseContract::class, FailedPasswordResetLinkRequestResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        $this->registerViews();
        $this->configureEmails();
        $this->configureRateLimiting();
    }

    private function registerViews(): void
    {
        Fortify::loginView(static fn (): View => view('auth.login'));
        Fortify::registerView(static fn (): View => view('auth.register'));
        Fortify::requestPasswordResetLinkView(static fn (): View => view('auth.forgot-password'));
        Fortify::resetPasswordView(static fn (Request $request): View => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(static fn (): View => view('auth.verify-email'));
    }

    /**
     * Laravel sends notifications in the user's preferred language (User::preferredLocale),
     * or the language of the request when they have none.
     */
    private function configureEmails(): void
    {
        ResetPassword::toMailUsing(static function (User $user, string $token): MailMessage {
            $expiresIn = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject(__('mail.reset.subject'))
                ->line(__('mail.reset.intro'))
                ->action(__('mail.reset.action'), route('password.reset', [
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ]))
                ->line(__('mail.reset.expires', ['count' => $expiresIn]))
                ->line(__('mail.reset.ignore'));
        });

        VerifyEmail::toMailUsing(static fn (User $user, string $url): MailMessage => (new MailMessage)
            ->subject(__('mail.verify.subject'))
            ->line(__('mail.verify.intro'))
            ->action(__('mail.verify.action'), $url)
            ->line(__('mail.verify.expires', ['count' => (int) config('auth.verification.expire', 60)]))
            ->line(__('mail.verify.ignore')));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));

        RateLimiter::for('two-factor', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->session()->get('login.id')));
    }
}
