<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ContactIntentKind;
use App\Modules\Crm\Models\ContactIntentEvent;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Privacy\IpHash;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Testing\TestResponse;

/*
 * The WhatsApp section (P1-44): a band or a floating button that opens wa.me to the owner with
 * a message ready in the page language, and the click counter behind it (POST /clicks).
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->clicks = route('sites.clicks.store', ['site' => 'sara']);
});

/**
 * A Freelancer website at {$slug}.{sites.domain} with a WhatsApp section of the given variant
 * and the profile's public phone 01001234567, published unless $publish is false, drawn with the template $template.
 *
 * @param  array<string, mixed>  $changes  draft content changes, in every language
 */
function whatsappWebsite(string $variant = 'band', array $changes = [], bool $publish = true, string $slug = 'sara', ?Workspace $workspace = null, string $template = 'minimal'): Website
{
    $workspace ??= test()->workspace;

    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($variant, $changes, $publish, $slug, $workspace, $template): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::ArabicAndEnglish->locales());
        $website->update(['slug' => $slug, 'template_key' => $template]);
        app(AddSection::class)->handle($website, app(SectionRegistry::class)->find('whatsapp'), $variant);

        $section = whatsappSection($website);
        $content = $section->content;

        foreach (array_keys($content) as $code) {
            $content[$code] = [...$content[$code], ...$changes];
        }

        $section->forceFill(['content' => $content])->save();

        if ($publish) {
            app(PublishWebsite::class)->handle($website, $workspace->owner);
        }

        return $website;
    });
}

function whatsappSection(Website $website, string $type = 'whatsapp'): PageSection
{
    return PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', $type)->sole();
}

/**
 * The wa.me link a page should carry for the number and the message.
 */
function whatsappLink(string $digits, string $message): string
{
    return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
}

/**
 * Counts a click the way the page's script does.
 *
 * @param  array<string, mixed>  $data
 */
function whatsappClick(array $data, string $ip = '203.0.113.7'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->post(test()->clicks, $data);
}

it('opens WhatsApp to the owner with the message of the page language, and counts the click', function (string $variant): void {
    $website = whatsappWebsite($variant, ['phone' => '+201112223344']);
    $section = whatsappSection($website);

    $this->get(route('sites.page', ['site' => 'sara']))
        ->assertOk()
        ->assertSee(whatsappLink('201112223344', __('sections.defaults.whatsapp.message', [], 'ar')), false)
        ->assertSee(__('sections.defaults.whatsapp.button_label', [], 'ar'))
        ->assertSee('data-whatsapp-click="'.$section->id.'" data-click-url="'.route('sites.clicks.store', ['site' => 'sara'], false).'"', false)
        ->assertSee('target="_blank" rel="noopener noreferrer"', false);

    $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
        ->assertOk()
        ->assertSee(whatsappLink('201112223344', __('sections.defaults.whatsapp.message', [], 'en')), false)
        ->assertSee(__('sections.defaults.whatsapp.button_label', [], 'en'));
})->with(['band', 'floating']);

it('fixes the floating button at the bottom on the inline end, so Arabic pages put it on the left', function (): void {
    whatsappWebsite('floating', ['phone' => '+201112223344']);

    $html = (string) $this->get(route('sites.page', ['site' => 'sara']))->assertOk()->getContent();
    preg_match('/<a\s[^>]*data-whatsapp-float[^>]*>/', $html, $button);

    expect($html)->toContain('dir="rtl"')
        ->and($button[0] ?? '')->toContain('fixed end-4 bottom-4')
        ->not->toContain('right-4')
        ->not->toContain('left-4');
});

it('keeps the floating button out of the vCard tabs, on every tab', function (): void {
    whatsappWebsite('floating', ['phone' => '+201112223344'], template: 'vcard');

    $html = (string) $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))->assertOk()->getContent();

    expect(strpos($html, 'data-whatsapp-float'))->toBeGreaterThan((int) strpos($html, '</main>'))
        ->and($html)->not->toContain('>'.__('sections.defaults.whatsapp.title', [], 'en').'</button>');
});

it('uses the profile\'s public phone when the section has no number, and shows nothing with neither', function (): void {
    $website = whatsappWebsite('band');

    $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
        ->assertSee(whatsappLink('201001234567', __('sections.defaults.whatsapp.message', [], 'en')), false);

    ProfessionalProfile::withoutWorkspaceScope()->update(['public_phone' => null]);
    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn () => app(PublishWebsite::class)->handle($website->fresh(), $this->workspace->owner));

    $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
        ->assertOk()
        ->assertDontSee('wa.me', false)
        ->assertDontSee(__('sections.defaults.whatsapp.title', [], 'en'))
        ->assertDontSee(__('site.preview.no_whatsapp', [], 'en'));
});

it('notes the missing number in the draft preview and counts no click there', function (): void {
    $website = whatsappWebsite('band', publish: false);
    ProfessionalProfile::withoutWorkspaceScope()->update(['public_phone' => null]);
    $this->actingAs($this->workspace->owner);
    enterWorkspace($this->workspace);

    $this->get(route('websites.preview', ['website' => $website]))
        ->assertOk()
        ->assertSee(__('site.preview.no_whatsapp', [], 'ar'))
        ->assertDontSee('data-whatsapp-click', false);

    ProfessionalProfile::withoutWorkspaceScope()->update(['public_phone' => '01001234567']);

    $this->get(route('websites.preview', ['website' => $website]))
        ->assertOk()
        ->assertSee('https://wa.me/201001234567', false)
        ->assertDontSee('data-whatsapp-click', false);
});

it('records a click as a contact intent of the website, with the page language and a hashed IP only', function (): void {
    $website = whatsappWebsite('floating', ['phone' => '+201112223344']);
    $section = whatsappSection($website);

    whatsappClick(['section_id' => $section->id, 'locale' => 'en'])->assertNoContent();
    whatsappClick(['section_id' => $section->id, 'locale' => 'fr'], '203.0.113.8')->assertNoContent();

    $events = ContactIntentEvent::withoutWorkspaceScope()->orderBy('ip_hash', IpHash::of('203.0.113.7') < IpHash::of('203.0.113.8') ? 'asc' : 'desc')->get();

    expect($events)->toHaveCount(2)
        ->and($events[0])
        ->workspace_id->toBe($this->workspace->id)
        ->website_id->toBe($website->id)
        ->section_id->toBe($section->id)
        ->kind->toBe(ContactIntentKind::WhatsappClick)
        ->locale->toBe('en')
        ->ip_hash->toBe(IpHash::of('203.0.113.7'))
        ->and($events[0]->created_at)->not->toBeNull()
        ->and($events[1]->locale)->toBe('ar')
        ->and(array_keys($events[0]->getAttributes()))->toEqualCanonicalizing(['id', 'workspace_id', 'website_id', 'section_id', 'kind', 'locale', 'ip_hash', 'created_at']);
});

it('counts clicks only on a WhatsApp section of the published website at the address', function (): void {
    $website = whatsappWebsite('band');
    $contact = whatsappSection($website, 'contact');
    $other = whatsappSection(whatsappWebsite('band', slug: 'omar', workspace: Workspace::factory()->create()));

    whatsappClick(['section_id' => $contact->id])->assertNotFound();
    whatsappClick(['section_id' => $other->id])->assertNotFound();
    whatsappClick(['section_id' => '01jnotasection0000000000000'])->assertNotFound();
    whatsappClick([])->assertNotFound();

    expect(ContactIntentEvent::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('counts no click on a website that is not published', function (): void {
    $website = whatsappWebsite('band', publish: false);

    whatsappClick(['section_id' => whatsappSection($website)->id])->assertNotFound();

    expect(ContactIntentEvent::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('limits the clicks a visitor can count', function (): void {
    config(['sites.clicks.visitor_per_minute' => 2]);
    $section = whatsappSection(whatsappWebsite('band'));

    whatsappClick(['section_id' => $section->id])->assertNoContent();
    whatsappClick(['section_id' => $section->id])->assertNoContent();
    whatsappClick(['section_id' => $section->id])->assertTooManyRequests();
    whatsappClick(['section_id' => $section->id], '203.0.113.99')->assertNoContent();

    expect(ContactIntentEvent::withoutWorkspaceScope()->count())->toBe(3);
});

it('refuses a click bigger than the size limit', function (): void {
    $section = whatsappSection(whatsappWebsite('band'));

    whatsappClick(['section_id' => $section->id, 'locale' => str_repeat('a', 3000)])->assertStatus(413);

    expect(ContactIntentEvent::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('stores the owner\'s number once for every language in E.164, and refuses one that is not a phone number', function (): void {
    $website = whatsappWebsite('band', publish: false);
    $section = whatsappSection($website);
    $this->actingAs($this->workspace->owner);
    enterWorkspace($this->workspace);
    $content = fn (string $phone): array => ['content' => [
        'ar' => ['phone' => $phone, 'title' => 'راسلني', 'text' => '', 'button_label' => 'واتساب', 'message' => 'مرحبًا'],
        'en' => ['title' => 'Chat', 'text' => '', 'button_label' => 'WhatsApp', 'message' => 'Hello'],
    ]];

    $this->putJson(route('websites.sections.update', [$website, $section]), $content('12345'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.ar.phone']);

    expect($section->fresh()->content['ar']['phone'])->toBeNull();

    $this->putJson(route('websites.sections.update', [$website, $section]), $content('010 1222 3344'))->assertOk();

    expect($section->fresh()->content)
        ->ar->phone->toBe('+201012223344')
        ->en->phone->toBe('+201012223344')
        ->en->message->toBe('Hello');
});
