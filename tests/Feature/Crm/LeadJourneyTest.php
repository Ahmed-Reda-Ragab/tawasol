<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Mail;

/*
 * The first real lead (Sprint 8 QA, S8-12): a visitor sends a form on a published website,
 * the owner gets the email, and the lead is in the inbox with the answers the visitor gave,
 * for every form type and in both website languages.
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);

    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
});

/**
 * A published Arabic and English website at sara.{sites.domain} with every form section.
 */
function leadJourneyWebsite(): Website
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function (): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'sara']);

        foreach (['callback' => 'card', 'service_request' => 'form', 'consultation' => 'form'] as $type => $variant) {
            app(AddSection::class)->handle($website, app(SectionRegistry::class)->find($type), $variant);
        }

        app(PublishWebsite::class)->handle($website, test()->workspace->owner);

        return $website;
    });
}

/**
 * What a visitor types into each form, with a message the inbox must show.
 *
 * @return array<string, string>
 */
function leadJourneyAnswers(string $type, string $message): array
{
    $service = (string) Service::withoutWorkspaceScope()->value('id');

    return match ($type) {
        'contact' => ['name' => 'سارة أحمد', 'email' => 'sara@example.com', 'phone' => '01012345678', 'message' => $message],
        'callback' => ['name' => 'سارة أحمد', 'phone' => '01012345678', 'time_window' => 'evening'],
        'service_request' => ['service' => $service, 'message' => $message, 'timeline' => 'month', 'name' => 'سارة أحمد', 'phone' => '01012345678', 'email' => 'sara@example.com'],
        'consultation' => ['service' => $service, 'preferred_contact' => 'whatsapp', 'message' => $message, 'name' => 'سارة أحمد', 'phone' => '01012345678'],
    };
}

it('takes a visitor\'s request from the published form to the owner\'s email and inbox', function (string $type, string $language): void {
    Mail::fake();
    $website = leadJourneyWebsite();
    $section = PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', $type)->sole();
    $inbox = route('leads.index');
    $message = $type === 'callback' ? null : "Message for {$type} in {$language}";

    $this->withHeader('Accept', 'application/json')
        ->post(route('sites.forms.store', ['site' => 'sara']), [
            FormSchema::SECTION_INPUT => $section->id,
            FormSchema::LOCALE_INPUT => $language,
            FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($website->id, $section->id, now()->getTimestamp() - 10),
            FormSchema::HONEYPOT_INPUT => '',
            ...leadJourneyAnswers($type, (string) $message),
        ])
        ->assertOk()
        ->assertJson(['ok' => true]);

    $lead = Lead::withoutWorkspaceScope()->sole();
    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo($this->workspace->owner->email) && $mail->lead->id === $lead->id);

    app(CurrentWorkspace::class)->set($this->workspace->toContext());
    $this->actingAs($this->workspace->owner);

    $this->get($inbox)->assertOk()->assertSee('سارة أحمد');

    $page = $this->get(route('leads.show', $lead))->assertOk()->assertSee('سارة أحمد');

    if ($message !== null) {
        $page->assertSee($message);
    }
})->with(['contact', 'callback', 'service_request', 'consultation'])->with(['ar', 'en']);
