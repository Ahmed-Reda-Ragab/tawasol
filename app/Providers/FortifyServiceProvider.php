<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\FailedPasswordResetLinkRequestResponse;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\VerifyEmailResponse;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Fortify;

/**
 * Wires Fortify (ADR-002): the actions that create and update users and the
 * login rate limits. Fortify owns the auth routes; our Blade views render them.
 * Auth emails are built here from lang/{ar,en}/mail.php, in the recipient's language.
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Fortify routes and the limiter each one gets (configureRateLimiting): per IP for the
     * signed-out forms, per user for the account security changes.
     *
     * @var array<string, string>
     */
    private const array THROTTLED_ROUTES = [
        'login.store' => 'login-ip',
        'register.store' => 'register',
        'password.email' => 'password-reset',
        'password.update' => 'password-reset',
        'user-password.update' => 'account-security',
        'user-profile-information.update' => 'account-security',
        'two-factor.enable' => 'account-security',
        'two-factor.confirm' => 'account-security',
        'two-factor.disable' => 'account-security',
        'two-factor.regenerate-recovery-codes' => 'account-security',
    ];

    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponseContract::class, FailedPasswordResetLinkRequestResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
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
        Fortify::confirmPasswordView(static fn (): View => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(static fn (): View => view('auth.two-factor-challenge'));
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

    /**
     * Failed sign-ins are counted per email + IP by Fortify (config/fortify.php).
     * On top of that, each IP gets a ceiling per auth form, so one machine cannot
     * spray many accounts, sign up in bulk or flood inboxes with reset emails.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->session()->get('login.id')));

        RateLimiter::for('login-ip', static fn (Request $request): Limit => Limit::perMinute(20)->by((string) $request->ip()));
        RateLimiter::for('register', static fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->ip()));
        RateLimiter::for('password-reset', static fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->ip()));

        // Changing the password (which checks the current one), the email or two-step verification.
        RateLimiter::for('account-security', static fn (Request $request): Limit => Limit::perMinute(max(1, (int) config('security.rate_limits.account_security')))
            ->by('user:'.(string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // Fortify registers its routes while booting; with cached routes they already carry these.
        $this->app->booted(static function (Application $app): void {
            $routes = $app->make(Router::class)->getRoutes();
            $routes->refreshNameLookups();

            foreach (self::THROTTLED_ROUTES as $name => $limiter) {
                $route = $routes->getByName($name);
                $middleware = 'throttle:'.$limiter;

                if ($route !== null && ! in_array($middleware, $route->middleware(), true)) {
                    $route->middleware($middleware);
                }
            }
        });
    }
}
