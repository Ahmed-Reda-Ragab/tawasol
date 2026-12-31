<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Testing\TestResponse;

/*
 * Add-ons on a published form (S25): shown under the service menu, checked against the
 * chosen service on the server, and kept with the lead at the prices of that day.
 */

beforeEach(function (): void {
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
    $this->workspace = Workspace::factory()->create(['default_locale' => 'en']);

    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), function (): void {
        $this->service = Service::factory()->create(['name' => ['en' => 'Branding'], 'price_type' => 'fixed', 'price_amount' => 100000, 'currency' => 'EGP']);
        $this->addon = ServiceAddon::factory()->for($this->service)->create(['name' => ['en' => 'Express delivery'], 'price_amount' => 25000]);
        $this->otherAddon = ServiceAddon::factory()->for(Service::factory()->state(['name' => ['en' => 'Printing']]))->create(['name' => ['en' => 'Glossy paper']]);

        $this->website = app(CreateWebsite::class)->handle('Studio', app(PresetRegistry::class)->find('freelancer'), [Locale::English]);
        $this->website->update(['slug' => 'studio']);
        app(AddSection::class)->handle($this->website, app(SectionRegistry::class)->find('service_request'), 'form');
        app(PublishWebsite::class)->handle($this->website, $this->workspace->owner);
        $this->section = PageSection::query()->where('website_id', $this->website->id)->where('type', 'service_request')->sole();
    });
});

/**
 * @param  array<string, mixed>  $input
 */
function sendWithAddons(array $input): TestResponse
{
    return test()->withHeader('Accept', 'application/json')->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => test()->section->id,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue(test()->website->id, test()->section->id, now()->getTimestamp() - 10),
        FormSchema::HONEYPOT_INPUT => '',
        'service' => test()->service->id,
        'message' => 'A logo for a cafe.',
        'timeline' => 'month',
        'name' => 'Sara',
        'phone' => '01012345678',
        'email' => 'sara@example.com',
        ...$input,
    ]);
}

it('offers each service\'s add-ons with their price under the service menu', function (): void {
    $this->get(route('sites.page', ['site' => 'studio']))
        ->assertOk()
        ->assertSee('data-depends-value="'.$this->service->id.'"', false)
        ->assertSee('name="service_addons[]" value="'.$this->addon->id.'"', false)
        ->assertSeeInOrder(['Add-ons for “Branding”', 'Express delivery', "+EGP\u{00A0}250.00"]);
});

it('keeps the chosen add-ons and prices with the lead, whatever changes later', function (): void {
    sendWithAddons(['service_addons' => [$this->addon->id, $this->otherAddon->id, 'forged', ['x']]])->assertOk();

    $submission = FormSubmission::withoutWorkspaceScope()->sole();
    $lead = Lead::withoutWorkspaceScope()->sole();
    $answers = collect($submission->answers);

    expect($answers->firstWhere('key', 'service_addons')['value'])->toBe('Express delivery')
        ->and($answers->pluck('key')->take(2)->all())->toBe(['service', 'service_addons'])
        ->and($lead->package)->toEqual(['name' => 'Branding', 'price_type' => 'fixed', 'amount' => 100000, 'currency' => 'EGP', 'addons' => [['name' => 'Express delivery', 'amount' => 25000]]]);

    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), function (): void {
        $this->service->update(['price_amount' => 999900]);
        $this->addon->delete();
    });

    app()->setLocale('en');
    $this->actingAs($this->workspace->owner)->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(__('crm.package.title'))
        ->assertSee("EGP\u{00A0}1,250.00")
        ->assertDontSee('9,999.00');
});

it('accepts a request without add-ons, or with malformed ones', function (array $input): void {
    sendWithAddons($input)->assertOk();

    expect(Lead::withoutWorkspaceScope()->sole()->package['addons'])->toBe([])
        ->and(array_column(FormSubmission::withoutWorkspaceScope()->sole()->answers, 'key'))->not->toContain('service_addons');
})->with([
    'none' => [[]],
    'not a list' => [['service_addons' => 'x']],
]);

it('gives a lead released from spam the package kept with its submission', function (): void {
    $package = ['name' => 'Branding', 'price_type' => 'fixed', 'amount' => 5000, 'currency' => 'EGP', 'addons' => []];
    $held = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): FormSubmission => FormSubmission::factory()->held(SpamReason::TooFast)->create(['website_id' => $this->website->id, 'package' => $package]));

    $this->actingAs($this->workspace->owner)->patch(route('spam.update', $held))->assertRedirect();

    expect(Lead::withoutWorkspaceScope()->sole()->package)->toEqual($package);
});

it('never loses a request when the package cannot be read', function (): void {
    $real = app(ServiceCatalog::class);
    $catalog = Mockery::mock(ServiceCatalog::class);
    $catalog->shouldReceive('active')->andReturnUsing($real->active(...));
    $catalog->shouldReceive('names')->andReturnUsing($real->names(...));
    $catalog->shouldReceive('requested')->andThrow(new RuntimeException('down'));
    $this->app->instance(ServiceCatalog::class, $catalog);

    sendWithAddons([])->assertOk();

    expect(Lead::withoutWorkspaceScope()->sole()->package)->toBeNull();
});
