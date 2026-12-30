<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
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
use App\Support\Tenancy\CurrentWorkspace;

/*
 * The request buttons (P1-45): "Request this service" on the services cards, leading to the
 * service request form with the service chosen, and the header's main button, which the owner
 * points at the contact, service request or consultation form, or WhatsApp.
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function buttonsInWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A Freelancer website (hero, about, services, contact) at sara.{sites.domain} drawn with
 * $template, with one service, the given sections added and the given website settings,
 * published unless $publish is false. $arrange runs on the draft first.
 *
 * @param  array<string, string>  $add  section type => variant
 * @param  array<string, mixed>  $settings
 * @param  (Closure(Website): mixed)|null  $arrange
 */
function buttonsWebsite(string $template = 'minimal', array $add = ['service_request' => 'form'], array $settings = [], bool $publish = true, ?Closure $arrange = null): Website
{
    return buttonsInWorkspace(function () use ($template, $add, $settings, $publish, $arrange): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::ArabicAndEnglish->locales());
        $website->update(['slug' => 'sara', 'template_key' => $template, 'settings' => $settings]);

        foreach ($add as $type => $variant) {
            app(AddSection::class)->handle($website, app(SectionRegistry::class)->find($type), $variant);
        }

        if ($arrange !== null) {
            $arrange($website);
        }

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

function buttonsHide(Website $website, string $type): void
{
    PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', $type)->update(['is_visible' => false]);
}

/**
 * The published home page in English, or in Arabic (the first language, at the address root).
 */
function buttonsPage(string $locale = 'en'): string
{
    $parameters = $locale === 'ar' ? ['site' => 'sara'] : ['site' => 'sara', 'locale' => $locale];

    return (string) test()->get(route('sites.page', $parameters))->assertOk()->getContent();
}

/**
 * The header button's opening tag, found by its data-header-action attribute.
 */
function buttonsHeaderTag(string $html): string
{
    return preg_match('/<a\s[^>]*data-header-action="[^"]+"[^>]*>/', $html, $tag) === 1 ? $tag[0] : '';
}

describe('Request this service', function (): void {
    it('leads every service card to the service request form with the service chosen, in every theme', function (string $template): void {
        buttonsWebsite($template);
        $service = (string) Service::withoutWorkspaceScope()->value('id');

        expect(buttonsPage())->toContain(
            'href="?service='.$service.'#service_request"',
            'data-request-service="'.$service.'"',
            'Request this service',
            '<section id="service_request"',
        )->and(buttonsPage('ar'))->toContain('اطلب هذه الخدمة');
    })->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

    it('is left out while the page has no visible service request form', function (?string $hidden): void {
        buttonsWebsite(add: $hidden === null ? [] : ['service_request' => 'form'], arrange: function (Website $website) use ($hidden): void {
            if ($hidden !== null) {
                buttonsHide($website, $hidden);
            }
        });

        expect(buttonsPage())->toContain('Logo design')
            ->not->toContain('data-request-service', 'Request this service');
    })->with([
        'no service request section' => [null],
        'a hidden one' => ['service_request'],
    ]);

    it('stays on the draft preview, which chooses the service in place', function (): void {
        $website = buttonsWebsite(publish: false);
        $service = (string) Service::withoutWorkspaceScope()->value('id');
        $this->actingAs($this->workspace->owner);

        $this->get(route('websites.preview', ['website' => $website, 'lang' => 'en']))
            ->assertOk()
            ->assertSee('href="#service_request"', false)
            ->assertSee('data-request-service="'.$service.'"', false)
            ->assertDontSee('?service=', false);
    });
});

describe('the header button', function (): void {
    it('leads to the contact form unless the owner chose otherwise', function (string $template): void {
        buttonsWebsite($template, add: []);

        expect(buttonsHeaderTag(buttonsPage()))->toContain('href="#contact" data-header-action="contact"');
    })->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

    it('leads to the first section of the chosen form, in every theme', function (string $template, string $choice): void {
        buttonsWebsite($template, add: ['service_request' => 'form', 'consultation' => 'form'], settings: ['header_action' => $choice]);

        expect(buttonsHeaderTag(buttonsPage()))->toContain('href="#'.$choice.'" data-header-action="'.$choice.'"')
            ->and(buttonsPage())->toContain(__('site.header_action.'.$choice, [], 'en'));
    })->with(['minimal', 'modern', 'executive', 'vcard', 'tech'])->with(['service_request', 'consultation']);

    it('opens WhatsApp to the owner and counts the click', function (string $template): void {
        $website = buttonsWebsite($template, add: ['whatsapp' => 'band'], settings: ['header_action' => 'whatsapp']);
        $section = PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', 'whatsapp')->sole();

        expect(buttonsHeaderTag(buttonsPage()))->toContain(
            'href="https://wa.me/201001234567?text=',
            'target="_blank"',
            'rel="noopener noreferrer"',
            'data-whatsapp-click="'.$section->id.'" data-click-url="'.route('sites.clicks.store', ['site' => 'sara'], false).'"',
            'data-header-action="whatsapp"',
        );
    })->with(['minimal', 'vcard', 'tech']);

    it('falls back to the contact form without the chosen section, and shows no button without one', function (): void {
        $website = buttonsWebsite('executive', add: ['whatsapp' => 'band'], settings: ['header_action' => 'consultation'], arrange: function (Website $website): void {
            ProfessionalProfile::query()->update(['public_phone' => null]);
        });

        expect(buttonsHeaderTag(buttonsPage()))->toContain('href="#contact" data-header-action="contact"');

        buttonsInWorkspace(function () use ($website): void {
            $website->update(['settings' => ['header_action' => 'whatsapp']]);
            app(PublishWebsite::class)->handle($website, $this->workspace->owner);
        });

        expect(buttonsHeaderTag(buttonsPage()))->toContain('data-header-action="contact"');

        buttonsHide($website, 'contact');
        buttonsInWorkspace(fn () => app(PublishWebsite::class)->handle($website->fresh(), $this->workspace->owner));

        expect(buttonsPage())->not->toContain('data-header-action');
    });

    it('shows on wide screens too when the menu does not already link to it', function (): void {
        buttonsWebsite('executive', settings: ['header_action' => 'service_request']);

        expect(buttonsHeaderTag(buttonsPage()))->not->toContain('md:hidden');

        buttonsInWorkspace(function (): void {
            $website = Website::query()->sole();
            $website->update(['settings' => ['header_action' => 'contact']]);
            app(PublishWebsite::class)->handle($website, $this->workspace->owner);
        });

        expect(buttonsHeaderTag(buttonsPage()))->toContain('md:hidden');
    });

    it('shows visitors the published choice and the owner the draft one', function (): void {
        $website = buttonsWebsite('minimal', settings: ['header_action' => 'contact']);
        $preview = route('websites.preview', ['website' => $website]);
        $this->actingAs($this->workspace->owner);

        $this->put(route('websites.header-action.update', $website), ['header_action' => 'service_request'])
            ->assertRedirect(route('websites.show', $website))
            ->assertSessionHas('status', __('websites.status_messages.header_action_saved', [], 'en'));

        expect(buttonsHeaderTag((string) $this->get($preview)->assertOk()->getContent()))->toContain('data-header-action="service_request"')
            ->and(buttonsHeaderTag(buttonsPage()))->toContain('data-header-action="contact"');
    });
});

describe('the choice on the website page', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->workspace->owner);
    });

    it('offers every choice, marking those the page lacks', function (): void {
        $website = buttonsWebsite(publish: false, settings: ['header_action' => 'service_request']);

        $this->get(route('websites.show', $website))
            ->assertOk()
            ->assertSee(__('websites.header_action.title', [], 'en'))
            ->assertSee('action="'.route('websites.header-action.update', $website).'"', false)
            ->assertSee('<option value="service_request" selected>'.__('websites.header_action.choices.service_request', [], 'en').'</option>', false)
            ->assertSee(__('websites.header_action.choices.contact', [], 'en'))
            ->assertSee(__('websites.header_action.missing', ['choice' => __('websites.header_action.choices.consultation', [], 'en')], 'en'))
            ->assertSee(__('websites.header_action.missing', ['choice' => __('websites.header_action.choices.whatsapp', [], 'en')], 'en'));
    });

    it('saves the choice in the website settings, keeping the others', function (string $choice): void {
        $website = buttonsWebsite(publish: false, settings: ['kept' => 'yes']);

        $this->put(route('websites.header-action.update', $website), ['header_action' => $choice])->assertSessionHasNoErrors();

        expect($website->fresh()->settings)->toEqual(['kept' => 'yes', 'header_action' => $choice]);
    })->with(['contact', 'service_request', 'consultation', 'whatsapp']);

    it('refuses a choice it does not offer', function (mixed $choice): void {
        $website = buttonsWebsite(publish: false, settings: ['header_action' => 'consultation']);

        $this->from(route('websites.show', $website))
            ->put(route('websites.header-action.update', $website), ['header_action' => $choice])
            ->assertRedirect(route('websites.show', $website))
            ->assertSessionHasErrors('header_action');

        expect($website->fresh()->settings)->toEqual(['header_action' => 'consultation']);
    })->with([
        'booking, not yet' => ['booking'],
        'nothing' => [''],
        'a list' => [['contact']],
    ]);

    it('keeps the choice inside the workspace', function (): void {
        workspaceIsolation(fn (): Website => Website::factory()->create(['settings' => ['header_action' => 'contact']]))
            ->view(fn (Website $website): string => route('websites.show', $website))
            ->update(fn (Website $website): string => route('websites.header-action.update', $website), ['header_action' => 'whatsapp'])
            ->assert();
    });

    it('is only for signed-in owners', function (): void {
        $website = buttonsWebsite(publish: false);
        auth()->logout();

        $this->put(route('websites.header-action.update', $website), ['header_action' => 'whatsapp'])->assertRedirect(route('login'));

        expect($website->fresh()->settings)->toEqual([]);
    });
});
