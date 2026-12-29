<?php

declare(strict_types=1);

namespace App\Modules\Sites\Jobs;

use App\Enums\Locale;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\Mail\AutoReplyMail;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Emails the visitor of a new lead the website's auto-reply (P3-09), when it is on
 * and the visitor left an email: in the language they wrote in when the website has
 * it, else in the website's default language. At most one per visitor email and
 * website every PER_EMAIL_SECONDS, so a visitor who sends again is not flooded and
 * the form cannot be used to mail someone over and over. Replies go to the business's
 * public email when it has one. Carries ids only; runs in the lead's workspace.
 */
final class SendAutoReply implements ShouldQueue
{
    use Queueable;

    public const int PER_EMAIL_SECONDS = 86400;

    public int $tries = 3;

    public function __construct(
        public readonly string $leadId,
        public readonly string $websiteId,
    ) {}

    /**
     * Seconds to wait before each retry.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(LeadReader $leads, ProfileReader $profiles): void
    {
        $website = Website::query()->find($this->websiteId);

        if ($website === null) {
            return;
        }

        $settings = AutoReplySettings::of($website);
        $lead = $settings->enabled ? $leads->summary($this->leadId) : null;
        $email = $lead?->email !== null ? trim($lead->email) : '';

        if ($lead === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $key = 'auto-reply:'.hash('sha256', $website->id.'|'.mb_strtolower($email));

        if (! RateLimiter::attempt($key, 1, static fn (): bool => true, self::PER_EMAIL_SECONDS)) {
            return;
        }

        $locale = $this->language($website, $lead->locale);

        try {
            Mail::to($email)->send((new AutoReplyMail(
                websiteName: $website->name,
                text: $settings->textFor($locale),
                replyToEmail: $profiles->current($locale)?->publicEmail,
            ))->locale($locale->value));
        } catch (Throwable $exception) {
            RateLimiter::clear($key);

            throw $exception;
        }
    }

    private function language(Website $website, ?string $visitorLocale): Locale
    {
        $visitor = Locale::tryFrom((string) $visitorLocale);

        return $visitor !== null && in_array($visitor, $website->languages(), true) ? $visitor : $website->default_locale;
    }
}
