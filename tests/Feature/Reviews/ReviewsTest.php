<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Reviews\Http\Controllers\ReviewRequestController;
use App\Modules\Reviews\Mail\ReviewRequestMail;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);
});

function reviewWebsite(string $preset = 'freelancer'): Website
{
    return app(CreateWebsite::class)->handle('Bright Studio', app(PresetRegistry::class)->find($preset), SiteLanguages::from('en')->locales());
}

/**
 * @param  array<string, mixed>  $contact
 */
function wonLead(Website $website, array $contact = []): Lead
{
    return Lead::factory()
        ->for(Contact::factory()->create(['name' => 'Nour', 'email' => 'nour@example.com', 'phone_e164' => '+201001234567', 'locale' => 'en', ...$contact]))
        ->withStatus(LeadStatus::Won)
        ->create(['website_id' => $website->id]);
}

/**
 * Asks for a review and returns the client's link.
 */
function reviewLink(Lead $lead): string
{
    test()->post(route('leads.review-request.store', $lead), ['channel' => 'link'])->assertSessionMissing('error');

    return strtok((string) session(ReviewRequestController::LINK), '?');
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function reviewAnswer(array $changes = []): array
{
    return ['rating' => 4, 'body' => 'Careful work and on time.', 'display_name' => 'Nour H.', 'consent' => '1', ...$changes];
}

it('takes a review from the ask to the owner\'s website', function (): void {
    $website = reviewWebsite();
    app(AddSection::class)->handle($website, app(SectionRegistry::class)->find('reviews'), 'cards');
    app(PublishWebsite::class)->handle($website, $this->workspace->owner);
    $public = SiteAddress::url($website->refresh()->slug);
    $link = reviewLink(wonLead($website));

    $this->get($link)->assertOk()->assertSee('Bright Studio')->assertHeader('Referrer-Policy', 'no-referrer');
    $this->post($link, reviewAnswer())->assertSessionHasNoErrors()->assertRedirect($link);
    $this->get($public)->assertOk()->assertDontSee('Careful work and on time.');

    // On the app's own address: after a visit to the website, route() would use the website's.
    $decision = config('app.url').route('reviews.update', Review::query()->sole(), absolute: false);
    $this->patch($decision, ['published' => '1'])->assertSessionHas('status');
    $this->get($public)->assertSee('Careful work and on time.')->assertSee('4 out of 5 stars')->assertDontSee('aggregateRating');

    $this->patch($decision, ['published' => '0']);
    $this->get($public)->assertDontSee('Careful work and on time.');
});

it('accepts one answer per link and only with a rating, a text and consent', function (): void {
    $link = reviewLink(wonLead(reviewWebsite()));

    foreach (['rating' => 6, 'body' => 'short', 'display_name' => '', 'consent' => null] as $field => $value) {
        $this->post($link, reviewAnswer([$field => $value]))->assertSessionHasErrors($field);
    }

    $this->post($link, reviewAnswer());
    $this->post($link, reviewAnswer(['rating' => 1, 'body' => 'A second answer entirely.']));

    expect(Review::query()->sole())->rating->toBe(4)->body->toBe('Careful work and on time.');
});

it('stops a link that expired or was replaced', function (): void {
    $lead = wonLead(reviewWebsite());
    $first = reviewLink($lead);
    $second = reviewLink($lead);

    $this->get($first)->assertNotFound();
    $this->get($second)->assertOk();

    $this->travel(31)->days();
    $this->get($second)->assertOk()->assertSee('This link has expired');
    $this->post($second, reviewAnswer());

    expect(Review::query()->sole()->isSubmitted())->toBeFalse();
});

it('asks a client three times at most, and never after they answered', function (): void {
    $lead = wonLead(reviewWebsite());
    reviewLink($lead);
    reviewLink($lead);
    $link = reviewLink($lead);

    $this->post(route('leads.review-request.store', $lead), ['channel' => 'link'])->assertSessionHas('error');

    $this->post($link, reviewAnswer());
    Review::query()->update(['requests_count' => 1]);
    $this->post(route('leads.review-request.store', $lead), ['channel' => 'link'])->assertSessionHas('error');
});

it('asks only won leads of websites that may show reviews', function (LeadStatus $status, string $preset): void {
    $lead = wonLead(reviewWebsite($preset));
    $lead->update(['status' => $status]);

    $this->get(route('leads.show', $lead))->assertOk()->assertDontSee('Ask for a review by link');
    $this->post(route('leads.review-request.store', $lead), ['channel' => 'link'])->assertSessionHas('error');

    expect(Review::query()->exists())->toBeFalse();
})->with([
    'an open lead' => [LeadStatus::ProposalSent, 'freelancer'],
    'a doctor' => [LeadStatus::Won, 'doctor'],
    'a lawyer' => [LeadStatus::Won, 'lawyer'],
]);

it('emails the link in the client\'s language', function (): void {
    Mail::fake();
    $lead = wonLead(reviewWebsite(), ['locale' => 'ar']);

    $this->get(route('leads.show', $lead))->assertSee('Send it by email');
    $this->post(route('leads.review-request.store', $lead), ['channel' => 'email'])->assertSessionHas('status');

    Mail::assertQueued(ReviewRequestMail::class, static fn (ReviewRequestMail $mail): bool => $mail->hasTo('nour@example.com')
        && $mail->direction === 'rtl'
        && str_contains($mail->render(), '/review/'));
});

it('lets the client delete their review from the same link', function (): void {
    $link = reviewLink(wonLead(reviewWebsite()));
    $this->post($link, reviewAnswer());

    $this->delete($link)->assertOk()->assertSee('Your review was deleted.');

    expect(Review::query()->exists())->toBeFalse();
    $this->get($link)->assertNotFound();
});

it('deletes the review when its client is erased', function (): void {
    $website = reviewWebsite();
    $lead = wonLead($website);
    Review::factory()->published()->create(['lead_id' => $lead->id, 'website_id' => $website->id]);
    $other = Review::factory()->published()->create(['lead_id' => wonLead($website, ['name' => 'Omar'])->id, 'website_id' => $website->id]);

    $this->post(route('leads.contact-erasure.store', $lead), ['password' => 'password']);

    expect(Review::query()->pluck('id')->all())->toBe([$other->id]);
});

it('counts published reviews on the directory card, except in medicine and law', function (string $category, bool $shown): void {
    $website = reviewWebsite();
    app(PublishWebsite::class)->handle($website, $this->workspace->owner);
    DirectoryListing::factory()->create(['website_id' => $website->id, 'category' => $category]);
    Review::factory()->published()->create(['website_id' => $website->id]);
    Review::factory()->submitted()->create(['website_id' => $website->id]);

    $page = $this->get(route('explore.index'))->assertOk()->assertSee('Visit website');

    $shown ? $page->assertSee('1 client review') : $page->assertDontSee('client review');
})->with([['design', true], ['medicine', false], ['law', false]]);

it('keeps reviews inside their workspace', function (): void {
    workspaceIsolation(static fn (): Review => Review::factory()->submitted()->create())
        ->list(route('reviews.index'), static fn (Review $review): string => (string) $review->body)
        ->update(static fn (Review $review): string => route('reviews.update', $review), ['published' => '1'], 'PATCH')
        ->assert();
});
