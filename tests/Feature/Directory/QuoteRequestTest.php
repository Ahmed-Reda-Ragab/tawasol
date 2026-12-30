<?php

declare(strict_types=1);

use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Contracts\FormProtection;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DirectoryProfessionals;

/**
 * Listed professionals of one field, each with their own workspace.
 *
 * @return list<Website>
 */
function quoteProfessionals(int $count, string $category = 'design'): array
{
    return array_map(static fn (int $number): Website => DirectoryProfessionals::create("{$category}-pro-{$number}", ['category' => $category, 'governorate' => 'cairo']), range(1, $count));
}

function quoteListingId(Website $website): string
{
    return (string) DirectoryListing::withoutWorkspaceScope()->where('website_id', $website->id)->value('id');
}

/**
 * A filled-in form, its token old enough for a person to have written it.
 *
 * @param  list<Website>  $chosen
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function quoteForm(array $chosen, array $changes = []): array
{
    $token = app(FormProtection::class)->inputs('quote-request')['token'];
    test()->travel(10)->seconds();

    return [
        FormSchema::TOKEN_INPUT => $token,
        'category' => 'design',
        'professionals' => array_map(quoteListingId(...), $chosen),
        'details' => 'A logo and a menu for a small café.',
        'budget' => '10,000',
        'name' => 'Hany Fouad',
        'phone' => '01001234567',
        'consent' => '1',
        ...$changes,
    ];
}

it('sends the request as a lead to the chosen professionals only', function (): void {
    Mail::fake();
    [$first, $second, $third] = quoteProfessionals(3);

    $this->get(route('explore.quote.create', ['category' => 'design']))->assertOk()->assertSee('Name of design-pro-1');
    $this->post(route('explore.quote.store'), quoteForm([$first, $third]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('explore.quote.create'));
    $this->get(route('explore.quote.create'))->assertSee('data-quote="sent"', false);

    $leads = Lead::withoutWorkspaceScope()->get();
    expect($leads->pluck('website_id')->sort()->values()->all())->toBe(collect([$first->id, $third->id])->sort()->values()->all())
        ->and($leads->first()->form_type->value)->toBe('quote_request')
        ->and($leads->first()->message)->toBe('A logo and a menu for a small café.');
    Mail::assertSent(NewLeadMail::class, 2);
});

it('refuses more than three professionals, and one from another field or gone offline', function (): void {
    $designers = quoteProfessionals(4);
    $writer = DirectoryProfessionals::create('a-writer', ['category' => 'writing', 'governorate' => 'cairo']);

    $this->post(route('explore.quote.store'), quoteForm($designers))->assertSessionHasErrors('professionals');
    $this->post(route('explore.quote.store'), quoteForm([$designers[0], $writer]))->assertSessionHasErrors('professionals');

    DirectoryProfessionals::inWorkspace($designers[0], static fn () => app(UnpublishWebsite::class)->handle($designers[0]->refresh()));
    $this->post(route('explore.quote.store'), quoteForm([$designers[0]]))->assertSessionHasErrors('professionals');

    expect(Lead::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('needs a way to reach the visitor and their consent', function (array $changes, string $field): void {
    $chosen = quoteProfessionals(3);

    $this->post(route('explore.quote.store'), quoteForm([$chosen[0]], $changes))->assertSessionHasErrors($field);

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'no contact details' => [['phone' => null], 'phone'],
    'a phone nobody can call' => [['phone' => '12'], 'phone'],
    'no consent' => [['consent' => null], 'consent'],
    'a forged token' => [[FormSchema::TOKEN_INPUT => 'x'], 'form'],
]);

it('holds what a bot sends as spam', function (): void {
    $chosen = quoteProfessionals(3);

    $this->post(route('explore.quote.store'), quoteForm([$chosen[0]], [FormSchema::HONEYPOT_INPUT => 'http://spam.example']))->assertSessionHasNoErrors();

    expect(Lead::withoutWorkspaceScope()->exists())->toBeFalse()
        ->and(FormSubmission::withoutWorkspaceScope()->sole()->spam_verdict->value)->toBe('spam');
});

it('opens only in fields with enough professionals, and never in medicine', function (): void {
    quoteProfessionals(2);
    quoteProfessionals(3, 'medicine');

    $this->get(route('explore.quote.create'))->assertOk()->assertSee('Quote requests are not open yet');
    $this->get(route('explore.index', ['category' => 'design']))->assertDontSee('data-directory-quote', false);
    $this->get(route('explore.index', ['category' => 'medicine']))->assertDontSee('data-directory-quote', false);

    DirectoryProfessionals::create('design-pro-3');
    $this->get(route('explore.index', ['category' => 'design']))->assertSee('data-directory-quote', false);
});

it('allows the Turnstile widget on its page only, and refuses a failed challenge', function (): void {
    config(['services.turnstile.site_key' => 'key', 'services.turnstile.secret' => 'secret', 'security.csp.enabled' => true]);
    Http::fake(['*' => Http::response(['success' => false])]);
    $chosen = quoteProfessionals(3);

    $policy = (string) $this->get(route('explore.quote.create', ['category' => 'design']))->headers->get('Content-Security-Policy');
    expect(substr_count($policy, 'https://challenges.cloudflare.com'))->toBe(2)
        ->and((string) $this->get(route('explore.index'))->headers->get('Content-Security-Policy'))->not->toContain('cloudflare');

    $this->post(route('explore.quote.store'), quoteForm([$chosen[0]], ['cf-turnstile-response' => 'no']))->assertSessionHasErrors('form');
});

it('limits how many requests a visitor sends in an hour', function (): void {
    $chosen = quoteProfessionals(3);
    config(['directory.quotes.visitor_per_hour' => 1]);

    $this->post(route('explore.quote.store'), quoteForm([$chosen[0]]))->assertRedirect();
    $this->post(route('explore.quote.store'), quoteForm([$chosen[0]]))->assertTooManyRequests();
});
