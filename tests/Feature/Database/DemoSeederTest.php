<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Lead;
use App\Modules\Directory\Services\QuoteRequests;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\DemoAccounts;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
});

/**
 * The website's address in a language: its default language at the root, another under its code.
 */
function demoSiteUrl(Website $website, string $locale, string $path = ''): string
{
    $prefix = $locale === $website->default_locale->value ? '' : '/'.$locale;

    return SiteAddress::url($website->slug).$prefix.$path;
}

/*
 * One run of the whole seeder (about ten seconds), checked in one test: small pictures, and the
 * queue faked, so the image sizes and alert deliveries are left undone.
 */
it('builds every demo account, with every theme, section and variant, leads, appointments and live websites', function (): void {
    Queue::fake();
    $seeder = new DemoSeeder;
    $seeder->imageSize = 0.05;
    app()->instance(DemoSeeder::class, $seeder);

    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'like', '%@tawasol.test')->count())->toBe(count(DemoAccounts::personas()) + 1)
        ->and(User::query()->where('email', DemoAccounts::STAFF_EMAIL)->value('is_staff'))->toBeTrue()
        ->and(CarbonImmutable::hasTestNow())->toBeFalse();

    $used = PageSection::withoutGlobalScopes()->get(['type', 'variant'])->map(fn (PageSection $section): string => "{$section->type}/{$section->variant}");
    $offered = collect(app(SectionRegistry::class)->all())->flatMap(fn (SectionType $type): array => array_map(fn (string $variant): string => "{$type->key()}/{$variant}", $type->variants()));
    expect($offered->diff($used)->values()->all())->toBe([])
        ->and(Website::withoutWorkspaceScope()->distinct()->pluck('template_key')->sort()->values()->all())
        ->toBe(collect(app(ThemeRegistry::class)->all())->map(fn (Theme $theme): string => $theme->key)->sort()->values()->all());

    expect(Lead::withoutGlobalScopes()->pluck('status')->map->value->unique()->sort()->values()->all())
        ->toBe(['contacted', 'lost', 'new', 'proposal_sent', 'qualified', 'won'])
        ->and(Appointment::withoutGlobalScopes()->pluck('status')->map->value->unique()->all())
        ->toContain('requested', 'confirmed', 'completed', 'no_show', 'declined');

    $owners = User::query()->whereIn('id', Workspace::query()->select('owner_id'))->where('is_staff', false)->get();
    expect($owners)->toHaveCount(count(DemoAccounts::personas()));

    foreach ($owners as $owner) {
        foreach (['dashboard', 'leads.index', 'contacts.index', 'appointments.index', 'billing.index'] as $page) {
            $this->actingAs($owner)->get(route($page))->assertOk();
        }
    }

    // The websites last: after a request to a site's address, the test client builds the next URLs on it.
    $published = Website::withoutWorkspaceScope()->whereNotNull('published_version_id')->get();
    expect($published)->toHaveCount(16);

    foreach ($published as $website) {
        foreach ((array) $website->locales as $locale) {
            $this->get(demoSiteUrl($website, $locale))->assertOk();
        }
    }

    $this->get(SiteAddress::url('nextstack-careers'))->assertNotFound();

    expect(array_keys(app(QuoteRequests::class)->categories()))->toBe(['design', 'development', 'photography']);

    $cv = $this->get(demoSiteUrl($published->firstWhere('slug', 'omar'), 'en', '/cv/en'));
    $cv->assertOk();
    expect($cv->headers->get('Content-Type'))->toContain('application/pdf');

    expect(Hash::check('password', User::query()->where('email', DemoAccounts::STAFF_EMAIL)->value('password')))->toBeFalse()
        ->and(Hash::check(DemoAccounts::password(), User::query()->where('email', DemoAccounts::STAFF_EMAIL)->value('password')))->toBeTrue();

    // Removing them again leaves only the accounts that are not demo ones.
    $real = User::factory()->create(['email' => 'real@example.com']);
    $workspace = Workspace::factory()->create(['owner_id' => $real->id]);
    $this->artisan('demo:remove', ['--force' => true])->assertSuccessful();

    expect(User::query()->pluck('email')->all())->toBe(['real@example.com'])
        ->and(Workspace::withTrashed()->pluck('id')->all())->toBe([$workspace->id])
        ->and(Website::withoutGlobalScopes()->count())->toBe(0)
        ->and(DB::table('payment_records')->count())->toBe(0)
        ->and(DB::table('media')->count())->toBe(0);
});

it('refuses to run in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    (new DemoSeeder)->setContainer(app())->run();

    expect(User::query()->count())->toBe(0);
});

it('leaves the database alone when the demo accounts are already there', function (): void {
    User::factory()->create(['email' => DemoAccounts::STAFF_EMAIL]);

    (new DemoSeeder)->setContainer(app())->run();

    expect(User::query()->count())->toBe(1);
});
