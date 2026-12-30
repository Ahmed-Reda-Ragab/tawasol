<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The Download CV button (P2-18): the hero and about sections' toggle, the button in every
 * theme with a fallback to the other language's CV, and the download from the public site,
 * which streams only while the published website shows the button.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
});

/**
 * Runs the callback inside the workspace (this test's own by default).
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function siteCvIn(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * The workspace's profile, with a CV PDF in each of the given languages.
 *
 * @param  list<Locale>  $languages
 */
function siteCvProfile(array $languages = [Locale::Arabic, Locale::English], ?Workspace $workspace = null): ProfessionalProfile
{
    return siteCvIn(function () use ($languages): ProfessionalProfile {
        $profile = ProfessionalProfile::factory()->create(['name' => ['ar' => 'سارة منصور', 'en' => 'Sara Mansour'], 'bio' => ['ar' => 'مصممة هويات.', 'en' => 'Brand designer.']]);

        foreach ($languages as $language) {
            $path = tempnam(sys_get_temp_dir(), 'cv');
            file_put_contents($path, "%PDF-1.4\n% CV {$language->value}\n%%EOF\n");
            $profile->addMedia(new UploadedFile($path, 'cv.pdf', null, null, true))->toMediaCollection(ProfessionalProfile::cvCollection($language));
        }

        return $profile;
    }, $workspace);
}

/**
 * "Studio Sara" from the Freelancer preset at "sara", in Arabic and English, in the theme,
 * with the hero and about Download CV buttons on unless $showCv is false, published
 * unless $publish is false. $variants picks section layouts, e.g. ['hero' => 'split'].
 *
 * @param  array<string, string>  $variants
 */
function siteCvWebsite(string $theme = 'minimal', bool $showCv = true, bool $publish = true, array $variants = [], ?Workspace $workspace = null): Website
{
    $workspace ??= test()->workspace;

    return siteCvIn(function () use ($theme, $showCv, $publish, $variants, $workspace): Website {
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'sara', 'template_key' => $theme]);
        siteCvToggle($website, $showCv, $variants);

        if ($publish) {
            app(PublishWebsite::class)->handle($website, $workspace->owner);
        }

        return $website;
    }, $workspace);
}

/**
 * Turns the hero and about Download CV buttons on or off in the draft, in every language.
 *
 * @param  array<string, string>  $variants
 */
function siteCvToggle(Website $website, bool $on, array $variants = []): void
{
    PageSection::query()->where('website_id', $website->id)->whereIn('type', ['hero', 'about'])->get()->each(function (PageSection $section) use ($on, $variants): void {
        $content = $section->content ?? [];

        foreach (array_keys($content) as $language) {
            $content[$language]['show_cv'] = $on;
        }

        $section->update(['content' => $content, 'variant' => $variants[$section->type] ?? $section->variant]);
    });
}

function siteCvDownloadUrl(string $locale = 'ar', string $site = 'sara'): string
{
    return route('sites.cv.show', ['site' => $site, 'locale' => $locale]);
}

describe('the download', function (): void {
    it('streams the CV of a live website that shows the button, as a PDF attachment', function (): void {
        siteCvProfile();
        siteCvWebsite();

        $response = $this->get(siteCvDownloadUrl('en'))->assertOk();

        expect($response->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename=sara-mansour-cv-en.pdf')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($response->headers->get('Cache-Control'))->toContain('private')
            ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
            ->and($response->headers->getCookies())->toBe([])
            ->and($response->streamedContent())->toBe("%PDF-1.4\n% CV en\n%%EOF\n");
    });

    it('gives an Arabic-only name a safe ASCII file name', function (): void {
        siteCvProfile([Locale::Arabic]);
        siteCvWebsite();

        expect($this->get(siteCvDownloadUrl('ar'))->assertOk()->headers->get('Content-Disposition'))
            ->toMatch('/^attachment; filename=[a-z0-9-]*cv-ar\.pdf$/');
    });

    it('is a 404 unless the live website shows the button and the CV exists', function (Closure $arrange, string $locale): void {
        $arrange();

        $this->get(siteCvDownloadUrl($locale))->assertNotFound();
    })->with([
        'website not published' => [function (): void {
            siteCvProfile();
            siteCvWebsite(publish: false);
        }, 'ar'],
        'website suspended' => [function (): void {
            siteCvProfile();
            Website::withoutWorkspaceScope()->whereKey(siteCvWebsite()->id)->update(['status' => WebsiteStatus::Suspended]);
        }, 'ar'],
        'button off' => [function (): void {
            siteCvProfile();
            siteCvWebsite(showCv: false);
        }, 'ar'],
        'button on in the draft only' => [function (): void {
            siteCvProfile();
            siteCvIn(fn () => siteCvToggle(siteCvWebsite(showCv: false), true));
        }, 'ar'],
        'no CV in that language' => [function (): void {
            siteCvProfile([Locale::Arabic]);
            siteCvWebsite();
        }, 'en'],
        'the CV belongs to another workspace' => [function (): void {
            siteCvProfile(workspace: Workspace::factory()->create());
            siteCvIn(fn () => ProfessionalProfile::factory()->create());
            siteCvWebsite();
        }, 'ar'],
        'no website at the address' => [function (): void {
            siteCvProfile();
        }, 'ar'],
    ]);

    it('has no download for a language the product does not support', function (): void {
        siteCvProfile();
        siteCvWebsite();

        $this->get(SiteAddress::url('sara').'/cv/fr')->assertNotFound();
    });
});

describe('the button', function (): void {
    it('downloads the CV in the page language, in every theme and layout', function (string $theme, array $variants): void {
        siteCvProfile();
        siteCvWebsite($theme, variants: $variants);

        $this->get(route('sites.page', ['site' => 'sara']))
            ->assertOk()
            ->assertSee('href="'.route('sites.cv.show', ['site' => 'sara', 'locale' => 'ar'], false).'"', false)
            ->assertSee('data-cv-download="ar"', false)
            ->assertSee('download', false)
            ->assertSeeText('تنزيل السيرة الذاتية');

        $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
            ->assertOk()
            ->assertSee('href="'.route('sites.cv.show', ['site' => 'sara', 'locale' => 'en'], false).'"', false)
            ->assertSeeText('Download CV');
    })->with([
        'minimal' => ['minimal', []],
        'modern' => ['modern', []],
        'executive' => ['executive', []],
        'vcard' => ['vcard', []],
        'tech' => ['tech', []],
        'tech, split hero' => ['tech', ['hero' => 'split']],
        'shared split hero and image about' => ['minimal', ['hero' => 'split', 'about' => 'image']],
        'shared cover hero' => ['minimal', ['hero' => 'cover']],
    ]);

    it('offers the other language\'s CV when the page language has none', function (): void {
        siteCvProfile([Locale::Arabic]);
        siteCvWebsite();

        $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
            ->assertOk()
            ->assertSee('href="'.route('sites.cv.show', ['site' => 'sara', 'locale' => 'ar'], false).'"', false)
            ->assertSee('hreflang="ar"', false)
            ->assertSee('<bdi lang="ar">العربية</bdi>', false)
            ->assertDontSee('href="'.route('sites.cv.show', ['site' => 'sara', 'locale' => 'en'], false).'"', false);
    });

    it('is not there without a CV, or with the button off', function (bool $hasCv, bool $showCv): void {
        if ($hasCv) {
            siteCvProfile();
        } else {
            siteCvIn(fn () => ProfessionalProfile::factory()->create());
        }

        siteCvWebsite(showCv: $showCv);

        $this->get(route('sites.page', ['site' => 'sara']))->assertOk()->assertDontSee('data-cv-download', false);
    })->with([
        'no CV' => [false, true],
        'button off' => [true, false],
    ]);

    it('downloads through the dashboard in the owner\'s draft preview', function (): void {
        siteCvProfile();
        $website = siteCvWebsite(publish: false);

        $this->actingAs($this->workspace->owner)
            ->get(route('websites.preview', $website))
            ->assertOk()
            ->assertSee('href="'.route('profile.cv.show', ['locale' => 'ar']).'"', false);
    });
});

describe('the editor', function (): void {
    it('shows the toggle only while the profile has a CV, and links to the profile otherwise', function (): void {
        $website = siteCvWebsite(showCv: false, publish: false);
        $hero = siteCvIn(fn (): PageSection => PageSection::query()->where('website_id', $website->id)->where('type', 'hero')->sole());
        $editor = route('websites.sections.index', ['website' => $website, 'section' => $hero->id]);

        $this->actingAs($this->workspace->owner)
            ->withHeader('Accept-Language', 'en')
            ->get($editor)
            ->assertOk()
            ->assertSee('data-cv-missing', false)
            ->assertSee('href="'.route('profile.edit').'#cv"', false);

        siteCvProfile([Locale::English]);

        $this->get($editor)
            ->assertOk()
            ->assertDontSee('data-cv-missing', false)
            ->assertSeeText('Downloads the CV from your profile (English).');
    });

    it('saves the toggle once for every language', function (): void {
        siteCvProfile();
        $website = siteCvWebsite(showCv: false, publish: false);
        $hero = siteCvIn(fn (): PageSection => PageSection::query()->where('website_id', $website->id)->where('type', 'hero')->sole());

        $this->actingAs($this->workspace->owner)
            ->putJson(route('websites.sections.update', [$website, $hero]), ['content' => [
                'ar' => ['title' => 'سارة منصور', 'button_label' => 'تواصل معي', 'show_photo' => '1', 'show_cv' => '1'],
                'en' => ['title' => 'Sara Mansour', 'button_label' => 'Get in touch'],
            ]])
            ->assertOk();

        $content = siteCvIn(fn (): array => $hero->fresh()->content);

        expect($content['ar']['show_cv'])->toBeTrue()
            ->and($content['en']['show_cv'])->toBeTrue();
    });
});
