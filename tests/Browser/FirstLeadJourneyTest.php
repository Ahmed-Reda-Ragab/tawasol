<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Http\Origin;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Client\Request;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/*
 * The first-lead journey in a real browser (P1-22, S9-09): a new owner signs up, builds a
 * website from a preset, edits it and publishes it; a visitor sends its contact form on
 * {slug}.{sites.domain}; the owner finds the lead in the inbox, and is told once by email
 * and once on Telegram. Every page on the way must run without a JavaScript error.
 *
 * The plugin serves the app on 127.0.0.1:{port} and the browser resolves {slug}.localhost
 * to the same address (phpunit.xml pins SITES_DOMAIN to localhost), so the visitor really
 * opens the public site's own host. Mail and the Telegram Bot API are faked; the queue runs
 * the alerts in the visitor's request (QUEUE_CONNECTION=sync).
 */

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
        'services.turnstile.site_key' => null,
        'services.turnstile.secret' => null,
    ]);

    Mail::fake();
    Notification::fake();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 42]]),
    ]);
});

/**
 * The link of the verification email Fortify sent the new owner.
 */
function firstLeadJourneyVerificationUrl(User $owner): string
{
    $url = null;

    Notification::assertSentTo($owner, VerifyEmail::class, function (VerifyEmail $notification) use ($owner, &$url): bool {
        $url = $notification->toMail($owner)->actionUrl;

        return true;
    });

    return (string) $url;
}

/**
 * The owner connects a Telegram private chat. The bot conversation itself has its own tests
 * (TelegramConnectionTest); here the chat is simply linked.
 */
function firstLeadJourneyLinkTelegram(User $owner): NotificationChannel
{
    $workspace = Workspace::query()->where('owner_id', $owner->id)->sole();

    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): NotificationChannel => NotificationChannel::factory()
        ->for($owner, 'user')
        ->telegram('777000111')
        ->create());
}

/**
 * Serves the page's scripts and styles from the given origin, the way the public site gets
 * them from its own host in production. The plugin points every asset at 127.0.0.1, which
 * the browser treats as another origin on {slug}.localhost and refuses for module scripts.
 */
function firstLeadJourneyServeAssetsFrom(string $origin): void
{
    /** @var UrlGenerator $url */
    $url = app('url');
    $url->useAssetOrigin($origin);
}

it('takes a new owner from sign-up to a published website, and a visitor\'s request to the inbox, email and Telegram', function (string $language, string $browserLocale, string $visitorName): void {
    $copy = static fn (string $key, array $replace = []): string => __($key, $replace, $language);
    $appUrl = (string) config('app.url');
    $heroTitle = $language === 'ar' ? 'استوديو سارة للتصميم' : 'Sara Design Studio';
    $message = $language === 'ar' ? 'أحتاج هوية بصرية لمقهى جديد.' : 'I need a brand identity for a new café.';

    // 1. Sign up in the browser's language: a new account starts in the onboarding wizard,
    //    which this journey skips. Then open the link of the verification email.
    $page = visit(route('register'))->withLocale($browserLocale);
    $page->assertSee($copy('auth.register.title'))
        ->assertNoJavaScriptErrors()
        ->fill('name', 'Sara Ahmed')
        ->fill('email', 'sara@example.com')
        ->fill('password', 'journey-password-2026')
        ->fill('password_confirmation', 'journey-password-2026')
        ->check('terms')
        ->press($copy('auth.register.submit'))
        ->assertPathIs('/onboarding/language')
        ->assertSee($copy('onboarding.steps.language.title'))
        ->assertNoJavaScriptErrors();

    $page->navigate(route('dashboard'))
        ->assertSee($copy('dashboard.greeting', ['name' => 'Sara Ahmed']))
        ->assertNoJavaScriptErrors();

    $owner = User::query()->where('email', 'sara@example.com')->sole();
    expect($owner->locale)->toBe($language);

    $page->navigate(firstLeadJourneyVerificationUrl($owner))
        ->assertPathIs('/dashboard')
        ->assertNoJavaScriptErrors();
    expect($owner->refresh()->hasVerifiedEmail())->toBeTrue();

    $telegram = firstLeadJourneyLinkTelegram($owner);

    // 2. Create a website from the Freelancer preset.
    $page->navigate(route('websites.create'))
        ->assertSee($copy('websites.create_title'))
        ->assertNoJavaScriptErrors()
        ->fill('name', 'Studio Sara')
        ->radio('preset', 'freelancer')
        ->press($copy('websites.create.submit'))
        ->assertSee($copy('websites.status_messages.created'))
        ->assertNoJavaScriptErrors();

    $website = Website::withoutWorkspaceScope()->sole();
    expect($website)
        ->name->toBe('Studio Sara')
        ->preset_key->toBe('freelancer')
        ->workspace_id->toBe($telegram->workspace_id);

    // 3. Edit the hero's title in the editor and save it.
    $page->click($copy('websites.show.edit'))
        ->assertPathIs("/websites/{$website->id}/sections")
        ->assertNoJavaScriptErrors()
        ->fill("[name=\"content[{$language}][title]\"]", $heroTitle)
        ->press($copy('editor.form.save'))
        ->assertSeeIn('[data-save-status]', $copy('editor.form.saved'))
        ->assertNoJavaScriptErrors();

    $hero = PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', 'hero')->sole();
    expect($hero->content[$language]['title'])->toBe($heroTitle);

    // 4. Publish.
    $page->click('form[action$="/publication"] button[type="submit"]')
        ->assertSee($copy('publishing.status.published', ['address' => SiteAddress::display($website->slug)]))
        ->assertNoJavaScriptErrors();
    expect($website->refresh()->isLive())->toBeTrue();

    // 5. A visitor opens the public site on its own host and sends the contact form.
    $siteUrl = SiteAddress::url($website->slug);
    $contact = PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', 'contact')->sole();
    firstLeadJourneyServeAssetsFrom(Origin::of($siteUrl));

    $site = visit($siteUrl)->withLocale($browserLocale);
    $site->assertSee($heroTitle)
        ->assertNoJavaScriptErrors()
        ->fill('name', $visitorName)
        ->fill('email', 'laila@example.com')
        ->fill('phone', '01012345678')
        ->fill('message', $message);

    $this->travel(5)->seconds();

    $site->click("#form-{$contact->id} button[type=\"submit\"]")
        ->assertSee($copy('sections.defaults.contact.success_message'))
        ->assertNoJavaScriptErrors();

    firstLeadJourneyServeAssetsFrom($appUrl);

    $lead = Lead::withoutWorkspaceScope()->sole();
    expect($lead)
        ->website_id->toBe($website->id)
        ->message->toBe($message)
        ->and(FormSubmission::withoutWorkspaceScope()->sole()->lead_id)->toBe($lead->id);

    // 6. The owner finds the lead in the inbox.
    $page->navigate(route('leads.index'))
        ->assertSee($visitorName)
        ->assertNoJavaScriptErrors()
        ->navigate(route('leads.show', $lead))
        ->assertSee($message)
        ->assertNoJavaScriptErrors();

    // 7. The owner is told once on Telegram and once by email.
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === '777000111'
        && str_contains($request['text'], $visitorName)
        && str_contains($request['text'], route('leads.show', $lead)));
    Mail::assertSent(NewLeadMail::class, 1);
    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo('sara@example.com') && $mail->lead->id === $lead->id);
    expect(NotificationDelivery::withoutWorkspaceScope()->where('channel_id', $telegram->id)->sole()->status)->toBe(DeliveryStatus::Sent)
        ->and(NotificationDelivery::withoutWorkspaceScope()->where('channel_id', '!=', $telegram->id)->sole()->status)->toBe(DeliveryStatus::Sent);
})->with([
    'in Arabic' => ['ar', 'ar-EG', 'ليلى حسن'],
    'in English' => ['en', 'en-US', 'Laila Hassan'],
]);
