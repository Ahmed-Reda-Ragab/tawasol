<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IntakeSubmissions;

/**
 * The only event with this name.
 */
function productEventNamed(string $name): ProductEvent
{
    return ProductEvent::query()->where('name', $name)->sole();
}

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inProductEventsWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * Signs in as the owner of a new workspace and creates a website from the Freelancer
 * preset through the dashboard, at the address "sara", with a profile and a service.
 */
function productEventsWebsite(): Website
{
    test()->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    test()->actingAs(test()->workspace->owner);

    inProductEventsWorkspace(function (): void {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    });

    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar_en', 'preset' => 'freelancer']);

    return inProductEventsWorkspace(function (): Website {
        $website = Website::query()->sole();
        $website->update(['slug' => 'sara']);

        return $website;
    });
}

it('records a sign-up with the new user and their workspace, without their name or email', function (): void {
    $this->withHeader('Accept-Language', 'en')->post(route('register.store'), [
        'name' => 'Mona Elsayed',
        'email' => 'mona@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
    ]);

    $user = User::query()->sole();
    $event = productEventNamed(ProductEvents::SIGNED_UP);

    expect($event->user_id)->toBe($user->id)
        ->and($event->workspace_id)->toBe($user->current_workspace_id)
        ->and($event->properties)->toEqual(['locale' => 'en'])
        ->and($event->occurred_at)->not->toBeNull();
});

it('records a new website with its preset, theme and languages', function (): void {
    $website = productEventsWebsite();
    $event = productEventNamed(ProductEvents::WEBSITE_CREATED);

    expect($event->workspace_id)->toBe($website->workspace_id)
        ->and($event->user_id)->toBe($this->workspace->owner_id)
        ->and($event->properties)->toEqual(['website_id' => $website->id, 'preset' => 'freelancer', 'theme' => 'minimal', 'languages' => 'ar,en']);
});

it('records each publish with its version, and whether it is the first', function (): void {
    $website = productEventsWebsite();

    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');
    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');

    $events = ProductEvent::query()->where('name', ProductEvents::WEBSITE_PUBLISHED)->orderBy('id')->get();

    expect($events)->toHaveCount(2)
        ->and($events[0]->properties)->toEqual(['website_id' => $website->id, 'version' => 1, 'first' => true])
        ->and($events[1]->properties)->toEqual(['website_id' => $website->id, 'version' => 2, 'first' => false])
        ->and($events[0]->user_id)->toBe($this->workspace->owner_id)
        ->and($events[0]->workspace_id)->toBe($website->workspace_id);
});

it('records nothing when a publish is refused', function (): void {
    $website = productEventsWebsite();
    $this->workspace->owner->forceFill(['email_verified_at' => null])->save();

    $this->post(route('websites.publication.store', $website))->assertSessionHas('error');

    expect(ProductEvent::query()->where('name', ProductEvents::WEBSITE_PUBLISHED)->exists())->toBeFalse();
});

it('records a new lead without any of the visitor\'s details', function (): void {
    $website = productEventsWebsite();
    auth()->logout();

    $result = IntakeSubmissions::record($website);
    $event = productEventNamed(ProductEvents::LEAD_RECEIVED);

    expect($event->workspace_id)->toBe($website->workspace_id)
        ->and($event->user_id)->toBeNull()
        ->and($event->properties)->toEqual(['lead_id' => $result->leadId, 'website_id' => $website->id, 'form_type' => 'contact'])
        ->and(json_encode($event->getAttributes(), JSON_UNESCAPED_UNICODE))
        ->not->toContain('sara@example.com')
        ->not->toContain('سارة')
        ->not->toContain('01012345678')
        ->not->toContain(hash('sha256', '203.0.113.7'));
});

it('records a lead status change with both statuses and the member who made it', function (): void {
    $website = productEventsWebsite();
    $lead = inProductEventsWorkspace(fn (): Lead => Lead::factory()->create(['website_id' => $website->id]));

    $this->patch(route('leads.update', $lead), ['status' => LeadStatus::Contacted->value]);
    $this->patch(route('leads.update', $lead), ['status' => LeadStatus::Contacted->value]);

    $event = productEventNamed(ProductEvents::LEAD_STATUS_CHANGED);

    expect($event->properties)->toEqual(['lead_id' => $lead->id, 'from' => 'new', 'to' => 'contacted'])
        ->and($event->user_id)->toBe($this->workspace->owner_id)
        ->and($event->workspace_id)->toBe($this->workspace->id);
});

it('records opening the editor, but not moving around inside it', function (): void {
    $website = productEventsWebsite();
    $hero = inProductEventsWorkspace(fn (): PageSection => $website->sections()->where('type', 'hero')->sole());

    $this->get(route('websites.sections.index', $website))->assertOk();
    $this->get(route('websites.sections.index', ['website' => $website, 'section' => $hero->id]))->assertOk();
    $this->get(route('websites.sections.index', ['website' => $website, 'panel' => 'sections']))->assertOk();

    $event = productEventNamed(ProductEvents::EDITOR_OPENED);

    expect($event->properties)->toEqual(['website_id' => $website->id])
        ->and($event->user_id)->toBe($this->workspace->owner_id)
        ->and($event->workspace_id)->toBe($website->workspace_id);
});

it('takes the workspace and the user from the context when none is given', function (): void {
    $workspace = enterWorkspace();
    $this->actingAs($workspace->owner);

    app(ProductEvents::class)->record(ProductEvents::TELEGRAM_CONNECTED);
    app(ProductEvents::class)->record(ProductEvents::SHARE_KIT_USED, ['item' => 'qr_code']);

    expect(productEventNamed('telegram_connected')->only(['workspace_id', 'user_id']))->toBe(['workspace_id' => $workspace->id, 'user_id' => $workspace->owner_id])
        ->and(productEventNamed('share_kit_used')->properties)->toEqual(['item' => 'qr_code']);
});

it('keeps only properties that cannot identify a person', function (): void {
    app(ProductEvents::class)->record('test_event', [
        'website_id' => '01JABCDEFGHJKMNPQRSTVWXYZ0',
        'count' => 3,
        'ratio' => 0.5,
        'first' => true,
        'channel' => null,
        'email' => 'mona@example.com',
        'visitor_name' => 'Mona',
        'ip_hash' => str_repeat('a', 64),
        'note' => 'mona@example.com',
        'reference' => '+20 101 234 5678',
        'summary' => 'Two words',
        'long' => str_repeat('x', 65),
        'nested' => ['a' => 1],
        'Camel' => 'value',
        0 => 'positional',
    ]);

    expect(productEventNamed('test_event')->properties)->toEqual([
        'website_id' => '01JABCDEFGHJKMNPQRSTVWXYZ0',
        'count' => 3,
        'ratio' => 0.5,
        'first' => true,
        'channel' => null,
    ]);
});

it('never breaks the caller: a failure is logged and swallowed', function (): void {
    Log::spy();
    Schema::drop('product_events');

    app(ProductEvents::class)->record(ProductEvents::EDITOR_OPENED, ['website_id' => 'x']);

    Log::shouldHaveReceived('warning')->once()->withArgs(static fn (string $message, array $context): bool => $message === 'Product event not recorded.'
        && $context['event'] === 'editor_opened');
});

it('skips a name that is not snake_case', function (): void {
    app(ProductEvents::class)->record('Signed Up');

    expect(ProductEvent::query()->exists())->toBeFalse();
});
