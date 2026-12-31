<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Mail;

function failJob(string $name = 'App\\Jobs\\Example'): void
{
    $job = Mockery::mock(Job::class);
    $job->allows(['resolveName' => $name, 'getQueue' => 'default']);

    event(new JobFailed('database', $job, new RuntimeException('visitor@example.com was refused')));
}

/**
 * @return list<string>
 */
function sentAlerts(): array
{
    return Mail::mailer()->getSymfonyTransport()->messages()
        ->map(static fn ($sent): string => $sent->getEnvelope()->getRecipients()[0]->getAddress().' '.$sent->getOriginalMessage()->getTextBody())
        ->values()
        ->all();
}

it('emails staff about a failed job, without the error message', function (): void {
    config(['platform.support_email' => 'staff@tawasol.test']);

    failJob();

    expect(sentAlerts())->toHaveCount(1)
        ->and(sentAlerts()[0])->toContain('staff@tawasol.test', 'Example', 'RuntimeException')
        ->not->toContain('visitor@example.com');
});

it('sends one email an hour for each kind of job', function (): void {
    config(['platform.support_email' => 'staff@tawasol.test']);

    failJob();
    failJob();
    failJob('App\\Jobs\\Other');
    expect(sentAlerts())->toHaveCount(2);

    $this->travel(61)->minutes();
    failJob();
    expect(sentAlerts())->toHaveCount(3);
});

it('sends nothing without a support address', function (): void {
    config(['platform.support_email' => null]);

    failJob();

    expect(sentAlerts())->toBeEmpty();
});
