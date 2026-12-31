<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/*
 * The pricing section (P2-05): the owner's active services with a price, read live through
 * the catalog contract, the ones the owner picked, an optional highlighted plan, and the
 * price in the page language, as cards or a table.
 */

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
});

/**
 * Renders a pricing section in one layout, starting from its defaults, while the dashboard is
 * in the other language. $types are the other sections on the page.
 *
 * @param  array<string, mixed>  $content
 * @param  list<string>  $types
 */
function pricingHtml(array $content = [], string $variant = 'cards', Locale $locale = Locale::English, string $theme = 'without-views', bool $preview = false, array $types = []): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('pricing');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'pricing',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $type?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => $type?->defaultBinding(),
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview, $types))?->toHtml();
}

/**
 * The names of the plans the cards show, in order.
 *
 * @return list<string>
 */
function pricingPlanNames(string $html): array
{
    preg_match_all('#<h3 class="[^"]*" dir="auto">([^<]+)</h3>#u', $html, $names);

    return $names[1];
}

it('shows the price of each plan in the page language, its amount in a bdi', function (string $variant, Locale $locale, string $amount, string $label, string $hourly): void {
    Service::factory()->priced(PriceType::StartingAt, 150000)->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design'], 'sort_order' => 1]);
    Service::factory()->priced(PriceType::Hourly, 50000)->create(['name' => ['ar' => 'استشارة', 'en' => 'Consulting'], 'sort_order' => 2]);

    $html = pricingHtml(variant: $variant, locale: $locale);

    expect($html)->toMatch('#<bdi class="[^"]*">'.preg_quote($amount, '#').'</bdi>#u')
        ->toContain($label, $hourly);
})->with(['cards', 'table'])->with([
    'Arabic' => [Locale::Arabic, "\u{200F}1,500.00\u{00A0}ج.م.\u{200F}", 'يبدأ من', '/ ساعة'],
    'English' => [Locale::English, "EGP\u{00A0}1,500.00", 'Starting at', '/ hour'],
]);

it('says a price on request in words and leaves out paused services and hidden prices', function (string $variant): void {
    Service::factory()->priced(PriceType::OnRequest)->create(['name' => ['en' => 'Custom work']]);
    Service::factory()->priced(PriceType::Hidden)->create(['name' => ['en' => 'Secret price']]);
    Service::factory()->inactive()->create(['name' => ['en' => 'Paused']]);

    expect(pricingHtml(variant: $variant))->toContain('Custom work', 'On request')
        ->not->toContain('Secret price', 'Paused');
})->with(['cards', 'table']);

it('shows only the services the owner picked, in the owner\'s order', function (): void {
    $first = Service::factory()->create(['name' => ['en' => 'First'], 'sort_order' => 1]);
    Service::factory()->create(['name' => ['en' => 'Skipped'], 'sort_order' => 2]);
    $third = Service::factory()->create(['name' => ['en' => 'Third'], 'sort_order' => 3]);

    expect(pricingPlanNames(pricingHtml(['services' => [$third->id, $first->id]])))->toBe(['First', 'Third']);
});

it('never shows a picked service of another workspace', function (): void {
    $foreign = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Service => Service::factory()->create(['name' => ['en' => 'Foreign']]));
    $own = Service::factory()->create(['name' => ['en' => 'Own']]);

    expect(pricingPlanNames(pricingHtml(['services' => [$foreign->id, $own->id]])))->toBe(['Own']);
});

it('shows the first six services with a price when the owner picked none', function (): void {
    foreach (range(1, 7) as $position) {
        Service::factory()->create(['name' => ['en' => "Plan {$position}"], 'sort_order' => $position]);
    }

    expect(pricingPlanNames(pricingHtml()))->toBe(['Plan 1', 'Plan 2', 'Plan 3', 'Plan 4', 'Plan 5', 'Plan 6']);
});

it('marks the highlighted plan with the owner\'s badge, or the translated default', function (string $variant, Locale $locale, string $default): void {
    $popular = Service::factory()->create(['name' => ['ar' => 'متقدمة', 'en' => 'Pro'], 'sort_order' => 1]);
    Service::factory()->create(['name' => ['ar' => 'أساسية', 'en' => 'Basic'], 'sort_order' => 2]);

    $html = pricingHtml(['highlighted' => $popular->id], $variant, $locale);
    $highlighted = Str::before(Str::after($html, 'data-highlighted'), $locale === Locale::Arabic ? 'أساسية' : 'Basic');

    expect(substr_count($html, 'data-highlighted'))->toBe(1)
        ->and($highlighted)->toContain($default, $locale === Locale::Arabic ? 'متقدمة' : 'Pro')
        ->and(pricingHtml(['highlighted' => $popular->id, 'badge' => 'Best value'], $variant, $locale))->toContain('Best value')->not->toContain($default)
        ->and(pricingHtml(['highlighted' => $popular->id, 'badge' => ''], $variant, $locale))->toContain($default);
})->with(['cards', 'table'])->with([
    'Arabic' => [Locale::Arabic, 'الأكثر طلبًا'],
    'English' => [Locale::English, 'Most popular'],
]);

it('shows no badge when the highlighted service is not on show', function (): void {
    Service::factory()->create(['name' => ['en' => 'Shown']]);
    $paused = Service::factory()->inactive()->create(['name' => ['en' => 'Paused']]);

    expect(pricingHtml(['highlighted' => $paused->id]))->not->toContain('data-highlighted', 'Most popular');
});

it('lists the lines of the service description as its features, without bullets', function (string $variant): void {
    Service::factory()->create([
        'name' => ['en' => 'Website'],
        'description' => ['en' => "- Five pages\n\n• Contact form\n2. Two rounds of changes\n2.5 hours of training\n".implode("\n", array_map(fn (int $line): string => "Extra {$line}", range(1, 6)))],
    ]);

    expect(pricingHtml(variant: $variant))
        ->toContain('>Five pages<', '>Contact form<', '>Two rounds of changes<', '>2.5 hours of training<', '>Extra 4<')
        ->not->toContain('- Five pages', '• Contact', '>Extra 5<');
})->with(['cards', 'table']);

it('asks for its service when the page has a service request form, and only then', function (string $variant): void {
    $service = Service::factory()->create(['name' => ['en' => 'Logo design']]);

    expect(pricingHtml(variant: $variant, types: ['pricing', 'service_request']))
        ->toContain('href="?service='.$service->id.'#service_request"', 'data-request-service="'.$service->id.'"', 'Request this service')
        ->and(pricingHtml(variant: $variant, types: ['pricing']))->not->toContain('data-request-service', 'Request this service');
})->with(['cards', 'table']);

it('gives the plan cards\' request buttons the owner\'s button style', function (): void {
    $basic = Service::factory()->create(['name' => ['en' => 'Basic']]);
    $pro = Service::factory()->create(['name' => ['en' => 'Pro']]);

    $html = pricingHtml(['highlighted' => $pro->id], 'cards', types: ['pricing', 'service_request']);

    expect(Str::between($html, 'data-request-service="'.$pro->id.'"', '>'))->toContain('site-button ')->not->toContain('site-button-secondary')
        ->and(Str::between($html, 'data-request-service="'.$basic->id.'"', '>'))->toContain('site-button-secondary');
});

it('is left out without a service with a price, except in the preview', function (string $variant, string $theme): void {
    Service::factory()->priced(PriceType::Hidden)->create(['name' => ['en' => 'Secret price']]);

    expect(pricingHtml(variant: $variant, theme: $theme))->toBe('')
        ->and(pricingHtml(variant: $variant, theme: $theme, preview: true))->toContain('Add services with a price on the Services page');
})->with(['cards', 'table'])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('escapes the service name and the owner\'s badge', function (): void {
    $service = Service::factory()->create(['name' => ['en' => '<script>alert(1)</script>']]);

    expect(pricingHtml(['highlighted' => $service->id, 'badge' => '<b onmouseover=x>Hot</b>']))
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;', '&lt;b onmouseover=x&gt;Hot&lt;/b&gt;')
        ->not->toContain('<script>alert(1)', '<b onmouseover');
});

it('accepts picked services only as a short list of distinct ids', function (mixed $services, bool $passes): void {
    $rules = app(SectionRegistry::class)->find('pricing')->rules();

    expect(Validator::make(['services' => $services], $rules)->passes())->toBe($passes);
})->with([
    'none' => [[], true],
    'two ids' => [['01jtestservice00000000000a', '01JTESTSERVICE00000000000B'], true],
    'twelve ids' => [array_map(fn (int $n): string => "01jservice{$n}", range(10, 21)), true],
    'thirteen ids' => [array_map(fn (int $n): string => "01jservice{$n}", range(10, 22)), false],
    'the same id twice' => [['01jservicea', '01jservicea'], false],
    'not an id' => [['../etc/passwd'], false],
    'a single id' => ['01jservicea', false],
]);

it('accepts one highlighted service id or none', function (mixed $highlighted, bool $passes): void {
    $rules = app(SectionRegistry::class)->find('pricing')->rules();

    expect(Validator::make(['highlighted' => $highlighted], $rules)->passes())->toBe($passes);
})->with([
    'none' => [null, true],
    'an id' => ['01jtestservice00000000000a', true],
    'a list' => [['01jservicea'], false],
    'not an id' => ['<script>', false],
    'too long' => [str_repeat('a', 27), false],
]);

describe('editor', function (): void {
    beforeEach(function (): void {
        $this->workspace->owner->forceFill(['locale' => 'en'])->save();
        $this->actingAs($this->workspace->owner);
        $this->website = Website::factory()->create(['locales' => ['ar', 'en']]);
        $this->section = PageSection::factory()->create([
            'page_id' => WebsitePage::factory()->create(['website_id' => $this->website->id])->id,
            'type' => 'pricing',
            'variant' => 'cards',
            'content' => ['ar' => ['title' => 'الأسعار'], 'en' => ['title' => 'Prices']],
        ]);
    });

    it('offers the active services with a price to pick, and one to highlight', function (): void {
        $priced = Service::factory()->priced(PriceType::Fixed, 150000)->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
        Service::factory()->priced(PriceType::Hidden)->create(['name' => ['en' => 'Secret price']]);
        Service::factory()->inactive()->create(['name' => ['en' => 'Paused']]);

        $this->get(route('websites.sections.index', ['website' => $this->website, 'section' => $this->section->id]))
            ->assertOk()
            ->assertSee('name="content[ar][services][]"', false)
            ->assertSee('value="'.$priced->id.'"', false)
            ->assertSee('تصميم شعار')
            ->assertSee('name="content[ar][highlighted]"', false)
            ->assertSee(__('editor.services_picker.none', [], 'en'))
            ->assertDontSee('Secret price')
            ->assertDontSee('Paused')
            ->assertDontSee('name="content[en][services][]"', false);
    });

    it('says where to add services when none has a price', function (): void {
        $this->get(route('websites.sections.index', ['website' => $this->website, 'section' => $this->section->id]))
            ->assertOk()
            ->assertSee(__('editor.services_picker.empty_priced', [], 'en'))
            ->assertSee(route('services.index'), false)
            ->assertDontSee('name="content[ar][services][]"', false);
    });

    it('saves the picked and highlighted services once for every language', function (): void {
        $logo = Service::factory()->create();
        $site = Service::factory()->create();

        $this->putJson(route('websites.sections.update', [$this->website, $this->section]), ['content' => [
            'ar' => ['title' => 'الأسعار', 'services' => [$site->id, $logo->id, $site->id], 'highlighted' => $logo->id, 'badge' => 'الأفضل'],
            'en' => ['title' => 'Prices', 'badge' => 'Best'],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['content.ar.services.0']);

        $this->putJson(route('websites.sections.update', [$this->website, $this->section]), ['content' => [
            'ar' => ['title' => 'الأسعار', 'services' => [$site->id, $logo->id], 'highlighted' => $logo->id, 'badge' => 'الأفضل'],
            'en' => ['title' => 'Prices', 'services' => ['ignored'], 'badge' => 'Best'],
        ]])->assertOk();

        expect($this->section->fresh()->content)->toEqual([
            'ar' => ['title' => 'الأسعار', 'services' => [$site->id, $logo->id], 'highlighted' => $logo->id, 'badge' => 'الأفضل'],
            'en' => ['title' => 'Prices', 'services' => [$site->id, $logo->id], 'highlighted' => $logo->id, 'badge' => 'Best'],
        ]);
    });
});

it('lists what a package includes before its description, its delivery time and add-ons', function (string $variant): void {
    $service = Service::factory()->create(['name' => ['en' => 'Brand'], 'description' => ['en' => 'Old line'], 'features' => ['en' => "Logo\nGuide"], 'delivery_days' => 7]);
    ServiceAddon::factory()->for($service)->create(['name' => ['en' => 'Express']]);

    expect(pricingHtml(variant: $variant))->toContain('Logo', 'Guide', 'Delivered within 7 days', 'Express')
        ->not->toContain('Old line');
})->with(['cards', 'table']);

it('adds nothing to a plan without package details', function (string $variant): void {
    Service::factory()->create(['name' => ['en' => 'Plain']]);

    expect(pricingHtml(variant: $variant))->not->toContain('data-plan=');
})->with(['cards', 'table']);
