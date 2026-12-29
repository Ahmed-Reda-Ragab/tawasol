<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Jobs\SendAutoReply;
use App\Modules\Sites\Mail\AutoReplyMail;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A website in Arabic and English named "Sara Studio", its auto-reply on.
 *
 * @param  array<string, string>  $texts
 */
function autoReplyWebsite(bool $enabled = true, array $texts = []): Website
{
    return Website::factory()->create([
        'name' => 'Sara Studio',
        'default_locale' => 'ar',
        'locales' => ['ar', 'en'],
        'settings' => [AutoReplySettings::SETTING => ['enabled' => $enabled, 'text' => $texts]],
    ]);
}

it('saves the auto-reply and its text per language, keeping the other settings', function (): void {
    $website = Website::factory()->create(['default_locale' => 'ar', 'locales' => ['ar', 'en'], 'settings' => ['header_action' => 'whatsapp']]);

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee('action="'.route('websites.auto-reply.update', $website).'"', false)
        ->assertSeeText(AutoReplySettings::defaultText(Locale::English))
        ->assertSeeText(__('websites.auto_reply.off'));

    $this->put(route('websites.auto-reply.update', $website), [
        'enabled' => '1',
        'text' => ['ar' => " شكرًا لك\r\nسنرد قريبًا ", 'en' => ''],
    ])->assertRedirect(route('websites.show', $website))->assertSessionHas('status', __('websites.auto_reply.saved'));

    $settings = AutoReplySettings::of($website->refresh());
    expect($website->settings['header_action'])->toBe('whatsapp')
        ->and($settings->enabled)->toBeTrue()
        ->and($settings->textFor(Locale::Arabic))->toBe("شكرًا لك\nسنرد قريبًا")
        ->and($settings->textFor(Locale::English))->toBe(AutoReplySettings::defaultText(Locale::English));

    $this->get(route('websites.show', $website))->assertSeeText(__('websites.auto_reply.on'));
});

it('refuses a text longer than it sends', function (): void {
    $website = autoReplyWebsite(false);

    $this->put(route('websites.auto-reply.update', $website), ['enabled' => '1', 'text' => ['ar' => str_repeat('a', AutoReplySettings::TEXT_MAX_LENGTH + 1)]])
        ->assertInvalid(['text.ar']);

    expect(AutoReplySettings::of($website->refresh())->enabled)->toBeFalse();
});

it('emails the visitor the owner\'s text in their language, from the website\'s name', function (): void {
    Mail::fake();
    $website = autoReplyWebsite(texts: ['en' => "Thanks!\n<b>We</b> reply [soon](https://evil.example)"]);

    IntakeSubmissions::record($website, ['locale' => 'en', 'email' => 'Visitor@Example.com']);

    Mail::assertSent(AutoReplyMail::class, function (AutoReplyMail $mail): bool {
        $html = $mail->render();

        return $mail->hasTo('Visitor@Example.com')
            && $mail->locale === 'en'
            && $mail->hasFrom(config('mail.from.address'), 'Sara Studio')
            && $mail->envelope()->subject === 'We received your message: Sara Studio'
            && str_contains($html, 'Thanks!<br>&lt;b&gt;We&lt;/b&gt; reply [soon](https://evil.example)')
            && ! str_contains($html, 'href="https://evil.example"');
    });
});

it('writes in the website\'s default language when it does not have the visitor\'s', function (): void {
    Mail::fake();
    $website = Website::factory()->create(['name' => 'Sara Studio', 'default_locale' => 'ar', 'locales' => ['ar'], 'settings' => [AutoReplySettings::SETTING => ['enabled' => true, 'text' => []]]]);

    IntakeSubmissions::record($website, ['locale' => 'en']);

    Mail::assertSent(AutoReplyMail::class, fn (AutoReplyMail $mail): bool => $mail->locale === 'ar'
        && $mail->text === AutoReplySettings::defaultText(Locale::Arabic)
        && $mail->envelope()->subject === 'وصلتنا رسالتك: Sara Studio');
});

it('sends nothing when the auto-reply is off or the visitor left no email', function (bool $enabled, array $overrides): void {
    Mail::fake();

    IntakeSubmissions::record(autoReplyWebsite($enabled), $overrides);

    Mail::assertNotSent(AutoReplyMail::class);
})->with([
    'off' => [false, []],
    'no email' => [true, ['email' => null, 'answers' => [['key' => 'phone', 'label' => 'Phone', 'value' => '01012345678', 'type' => 'phone']]]],
]);

it('replies to one visitor email at most once a day per website', function (): void {
    Mail::fake();
    $website = autoReplyWebsite();
    $other = autoReplyWebsite();

    IntakeSubmissions::record($website, ['email' => 'sara@example.com']);
    IntakeSubmissions::record($website, ['email' => 'SARA@example.com']);
    IntakeSubmissions::record($other, ['email' => 'sara@example.com']);
    IntakeSubmissions::record($website, ['email' => 'omar@example.com', 'phone' => '01112345678']);

    Mail::assertSent(AutoReplyMail::class, 3);

    $this->travel(SendAutoReply::PER_EMAIL_SECONDS + 1)->seconds();
    IntakeSubmissions::record($website, ['email' => 'sara@example.com']);

    Mail::assertSent(AutoReplyMail::class, 4);
});

it('never replies to a lead moved out of the spam folder', function (): void {
    Mail::fake();
    $website = autoReplyWebsite();
    $submission = FormSubmission::factory()->held()->create(['website_id' => $website->id, 'locale' => 'en']);

    $this->patch(route('spam.update', $submission))->assertRedirect();

    expect(Lead::query()->count())->toBe(1);
    Mail::assertNotSent(AutoReplyMail::class);
});

it('never replies to spam', function (): void {
    Mail::fake();

    IntakeSubmissions::record(autoReplyWebsite(), ['spamVerdict' => 'spam', 'spamReason' => 'too_fast']);

    Mail::assertNotSent(AutoReplyMail::class);
});

it('queues the reply, so the visitor never waits for the mail provider', function (): void {
    Queue::fake();
    $website = autoReplyWebsite();

    $result = IntakeSubmissions::record($website);

    Queue::assertPushed(SendAutoReply::class, fn (SendAutoReply $job): bool => $job->leadId === $result->leadId && $job->websiteId === $website->id);
});

it('queues nothing for a website whose auto-reply is off', function (): void {
    Queue::fake();

    IntakeSubmissions::record(autoReplyWebsite(false));

    Queue::assertNotPushed(SendAutoReply::class);
});

it('keeps the auto-reply inside its workspace', function (): void {
    workspaceIsolation(fn (): Website => autoReplyWebsite(false))
        ->update(fn (Website $website): string => route('websites.auto-reply.update', $website), ['enabled' => '1', 'text' => ['ar' => 'Changed']])
        ->assert();
});

it('writes the auto-reply card in Arabic', function (): void {
    app()->setLocale('ar');
    $website = autoReplyWebsite(false);

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('websites.show', $website))
        ->assertOk()
        ->assertSeeText('الرد التلقائي')
        ->assertDontSee('websites.auto_reply.');
});
