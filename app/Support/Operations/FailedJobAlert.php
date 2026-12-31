<?php

declare(strict_types=1);

namespace App\Support\Operations;

use Illuminate\Mail\Message;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails staff (platform.support_email) when a queued job has run out of tries, at most once
 * an hour for each kind of job. It names the job, its queue and the kind of error only: the
 * error's message may hold a visitor's data. Sent at once rather than queued, because the
 * queue may be what is broken, and it never throws.
 */
final class FailedJobAlert
{
    public function send(JobFailed $event): void
    {
        try {
            $to = config('platform.support_email');
            $name = $event->job->resolveName();

            if (! is_string($to) || $to === '' || ! Cache::add('failed-job-alert:'.hash('sha256', $name), true, now()->addHour())) {
                return;
            }

            $locale = (string) config('app.locale');
            $body = (string) __('mail.failed_job.body', [
                'job' => $name,
                'queue' => $event->job->getQueue(),
                'error' => $event->exception::class,
                'time' => now()->toDateTimeString().' UTC',
            ], $locale);

            Mail::raw($body, static function (Message $message) use ($to, $locale): void {
                $message->to($to)->subject((string) __('mail.failed_job.subject', ['app' => config('app.name')], $locale));
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
