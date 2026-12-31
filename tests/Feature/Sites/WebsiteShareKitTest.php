<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\QrCodes;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * A website from the Freelancer preset at the address "sara", with a profile, published
 * by its owner unless $publish is false.
 */
function shareKitWebsite(string $languages = 'ar_en', bool $publish = true): Website
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function () use ($languages, $publish): Website {
        ProfessionalProfile::factory()->create();

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from($languages)->locales());
        $website->update(['slug' => 'sara']);

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

/**
 * The QR code bacon/bacon-qr-code draws for the text, drawn here independently of the app.
 */
function shareKitExpectedQr(string $text, string $format): string
{
    $renderer = $format === 'png'
        ? new GDLibRenderer(QrCodes::PNG_SIZE, QrCodes::MARGIN)
        : new ImageRenderer(new RendererStyle(QrCodes::SVG_SIZE, QrCodes::MARGIN), new SvgImageBackEnd);

    return (new Writer($renderer))->writeString($text, 'ISO-8859-1', ErrorCorrectionLevel::M());
}

it('downloads the QR code of the public address as SVG and as PNG', function (string $format, string $type): void {
    $website = shareKitWebsite();
    $url = SiteAddress::url('sara').'?src=qr';

    $response = $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => $format]))
        ->assertOk()
        ->assertHeader('Content-Type', $type)
        ->assertHeader('Content-Disposition', 'attachment; filename="sara-qr.'.$format.'"')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent())->toBe(shareKitExpectedQr($url, $format))
        ->not->toBe(shareKitExpectedQr(SiteAddress::url('other'), $format));
})->with([
    'SVG' => ['svg', 'image/svg+xml'],
    'PNG' => ['png', 'image/png'],
]);

it('sends a real PNG image and an SVG drawing', function (): void {
    $website = shareKitWebsite();

    $png = (string) $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'png']))->getContent();
    $svg = (string) $this->get(route('websites.qr-code.show', ['website' => $website]))->assertHeader('Content-Type', 'image/svg+xml')->getContent();
    $size = getimagesizefromstring($png);

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n")
        ->and($size[0] ?? null)->toBe(QrCodes::PNG_SIZE)
        ->and($size[1] ?? null)->toBe(QrCodes::PNG_SIZE)
        ->and($svg)->toContain('<svg')
        ->not->toContain('<script');
});

it('has no QR code while the website is not online', function (Closure $arrange): void {
    $website = $arrange();

    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'svg']))->assertNotFound();
    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'png']))->assertNotFound();

    expect(ProductEvent::query()->where('name', 'share_kit_used')->exists())->toBeFalse();
})->with([
    'a draft' => [fn (): Website => shareKitWebsite(publish: false)],
    'taken offline' => [fn (): Website => app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function (): Website {
        $website = shareKitWebsite();
        app(UnpublishWebsite::class)->handle($website);

        return $website;
    })],
]);

it('refuses a format it does not make', function (string $format): void {
    $website = shareKitWebsite();

    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => $format]))->assertNotFound();
})->with(['jpg', 'pdf', 'SVG']);

it('records each download as a use of the share kit', function (): void {
    $website = shareKitWebsite();

    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'png']));
    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'svg']));

    $events = ProductEvent::query()->where('name', 'share_kit_used')->orderBy('id')->get();

    expect($events)->toHaveCount(2)
        ->and($events[0]->properties)->toEqual(['website_id' => $website->id, 'action' => 'qr_download', 'format' => 'png'])
        ->and($events[1]->properties['format'])->toBe('svg')
        ->and($events[0]->workspace_id)->toBe($this->workspace->id);
});

it('keeps the QR code inside its workspace', function (): void {
    workspaceIsolation(function (): Website {
        $website = Website::factory()->create(['slug' => 'isolated-site']);
        $version = WebsiteVersion::factory()->for($website)->create();
        $website->forceFill(['status' => WebsiteStatus::Published, 'published_version_id' => $version->id, 'published_at' => now()])->save();

        return $website;
    })
        ->view(fn (Website $website): string => route('websites.qr-code.show', ['website' => $website, 'format' => 'svg']))
        ->view(fn (Website $website): string => route('websites.qr-code.show', ['website' => $website, 'format' => 'png']))
        ->assert();
});

it('is only for signed-in owners', function (): void {
    $website = shareKitWebsite();
    auth()->logout();

    $this->get(route('websites.qr-code.show', ['website' => $website, 'format' => 'svg']))->assertRedirect(route('login'));
});

it('shows the share kit on the website page once the website is online', function (): void {
    $website = shareKitWebsite();
    $arabic = __('share.message', [], 'ar').' '.SiteAddress::url('sara').'?src=link';
    $english = __('share.message', [], 'en').' '.SiteAddress::url('sara', Locale::English, Locale::Arabic).'?src=link';

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee('id="share-kit"', false)
        ->assertSee('value="'.SiteAddress::url('sara').'"', false)
        ->assertSee(e(route('websites.qr-code.show', ['website' => $website, 'format' => 'png'])), false)
        ->assertSee(e(route('websites.qr-code.show', ['website' => $website, 'format' => 'svg'])), false)
        ->assertSee(e('https://wa.me/?text='.rawurlencode($arabic)), false)
        ->assertSee(e('https://wa.me/?text='.rawurlencode($english)), false)
        ->assertSee(e('https://t.me/share/url?url='.rawurlencode(SiteAddress::url('sara').'?src=link').'&text='.rawurlencode(__('share.message', [], 'ar'))), false)
        ->assertSee('<svg', false)
        ->assertSee('role="status"', false)
        ->assertSeeText($arabic)
        ->assertSeeText($english);
});

it('links every message to the default page when the website has one language', function (): void {
    $website = shareKitWebsite('ar');
    $english = __('share.message', [], 'en').' '.SiteAddress::url('sara').'?src=link';

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee(e('https://wa.me/?text='.rawurlencode($english)), false)
        ->assertSeeInOrder(['lang="ar"', 'lang="en"'], false);
});

it('leaves the share kit off the page of a website that is not online', function (): void {
    $website = shareKitWebsite(publish: false);

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertDontSee('id="share-kit"', false)
        ->assertDontSee(route('websites.qr-code.show', ['website' => $website, 'format' => 'png']), false);
});
