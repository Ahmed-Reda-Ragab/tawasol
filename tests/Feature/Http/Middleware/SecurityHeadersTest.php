<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Vite;
use Illuminate\Testing\TestResponse;

/**
 * A published website at "hala", in Arabic, owned by a new workspace.
 */
function securityHeadersWebsite(): Website
{
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);

    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($workspace): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create();
        $website = app(CreateWebsite::class)->handle('Hala', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar')->locales());
        $website->update(['slug' => 'hala']);
        app(PublishWebsite::class)->handle($website, $workspace->owner);

        return $website;
    });
}

/**
 * The directives of a response's Content-Security-Policy, by name.
 *
 * @return array<string, string>
 */
function securityHeadersPolicy(TestResponse $response, string $header = 'Content-Security-Policy'): array
{
    $directives = [];

    foreach (explode(';', (string) $response->headers->get($header)) as $directive) {
        $parts = explode(' ', trim($directive), 2);

        if ($parts[0] !== '') {
            $directives[$parts[0]] = $parts[1] ?? '';
        }
    }

    return $directives;
}

it('sends the basic security headers on the app\'s pages', function (string $path): void {
    $this->get($path)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Permissions-Policy', config('security.permissions_policy'));
})->with([
    'the landing page' => ['/'],
    'the sign-in page' => ['/login'],
    'the pricing page' => ['/pricing'],
    'a missing page' => ['/no/such-page'],
    'the health check' => ['/up'],
]);

it('lets the app frame its own pages only, so the editor\'s preview iframe keeps working', function (): void {
    $website = securityHeadersWebsite();
    $this->actingAs(Workspace::query()->sole()->owner);

    $response = $this->get(route('websites.preview', $website))->assertOk();

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and(securityHeadersPolicy($response)['frame-ancestors'])->toBe("'self'")
        ->and(securityHeadersPolicy($response)['frame-src'])->toBe("'self'");
});

it('sends a content security policy without inline scripts on the dashboard', function (): void {
    $policy = securityHeadersPolicy($this->get('/login')->assertOk());

    expect($policy)
        ->toHaveKeys(['default-src', 'script-src', 'style-src', 'img-src', 'connect-src', 'form-action', 'base-uri', 'object-src', 'frame-ancestors'])
        ->and($policy['default-src'])->toBe("'self'")
        ->and($policy['script-src'])->toBe("'self' 'unsafe-eval'")
        ->and($policy['object-src'])->toBe("'none'")
        ->and($policy['form-action'])->toBe("'self'")
        ->and($policy['img-src'])->toContain('data:')->toContain('blob:');
});

it('allows assets, media and form targets from the configured origins', function (): void {
    config([
        'app.asset_url' => 'https://cdn.example.com/assets',
        'filesystems.disks.public.url' => 'https://media.example.com/storage',
        'security.csp.form_action' => ['https://pay.example.com/checkout', 'not a url'],
    ]);

    $policy = securityHeadersPolicy($this->get('/login'));

    expect($policy['script-src'])->toBe("'self' https://cdn.example.com 'unsafe-eval'")
        ->and($policy['img-src'])->toContain('https://cdn.example.com')->toContain('https://media.example.com')
        ->and($policy['form-action'])->toBe("'self' https://pay.example.com");
});

it('can send the policy as report-only, or not at all', function (): void {
    config(['security.csp.report_only' => true]);
    $reported = $this->get('/login');

    expect($reported->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and(securityHeadersPolicy($reported, 'Content-Security-Policy-Report-Only'))->toHaveKey('script-src');

    config(['security.csp.enabled' => false]);
    $off = $this->get('/login');

    expect($off->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($off->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('sends no content security policy while Vite\'s dev server runs', function (): void {
    $hot = storage_path('framework/testing/security-headers-hot');
    @mkdir(dirname($hot), 0755, true);
    file_put_contents($hot, 'http://127.0.0.1:5173');
    app(Vite::class)->useHotFile($hot);

    try {
        $response = $this->get('/login');
    } finally {
        @unlink($hot);
    }

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('sends Strict-Transport-Security on HTTPS only', function (): void {
    expect($this->get('http://localhost/login')->headers->has('Strict-Transport-Security'))->toBeFalse();

    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    config(['security.hsts.include_subdomains' => true, 'security.hsts.max_age' => 600]);

    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=600; includeSubDomains');
});

it('keeps a public website\'s stricter headers and adds the rest', function (): void {
    securityHeadersWebsite();

    $response = $this->get(str_replace('http://', 'https://', SiteAddress::url('hala')))->assertOk();

    expect($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and(securityHeadersPolicy($response)['default-src'])->toBe("'none'")
        ->and(securityHeadersPolicy($response)['frame-ancestors'])->toBe("'none'")
        ->and($response->headers->get('Permissions-Policy'))->toBe(config('security.permissions_policy'))
        ->and($response->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000')
        ->and($response->headers->getCookies())->toBeEmpty();
});

it('sees HTTPS behind a trusted proxy only', function (): void {
    $forwarded = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'];

    expect($this->withHeaders($forwarded)->get('/login')->headers->has('Strict-Transport-Security'))->toBeFalse();

    config(['trustedproxy.proxies' => '*']);

    $this->withHeaders($forwarded)->get('/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});
