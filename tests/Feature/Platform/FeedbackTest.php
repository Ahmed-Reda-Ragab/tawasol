<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Platform\Enums\FeedbackCategory;
use App\Modules\Platform\Models\Feedback;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create();
    $this->owner = User::query()->findOrFail($this->workspace->owner_id);
});

/**
 * A complete feedback form, with any field overridden.
 *
 * @param  array<string, string>  $overrides
 * @return array{feedback: array<string, string>}
 */
function feedbackInput(array $overrides = []): array
{
    return ['feedback' => [
        'category' => 'bug',
        'message' => 'The preview stays blank after I change the theme.',
        'url' => url('/websites?tab=design'),
        ...$overrides,
    ]];
}

it('puts the feedback button and its dialog on dashboard pages, and not on admin pages', function (): void {
    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'en')
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee("\$dispatch('open-modal', 'feedback')", false)
        ->assertSeeText('Send feedback')
        ->assertSee('action="'.route('feedback.store').'"', false)
        ->assertSee('name="feedback[url]"', false);

    signInAsStaff();

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('action="'.route('feedback.store').'"', false);
});

it('stores the feedback in the sender\'s workspace with the page it came from', function (): void {
    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'ar')
        ->postJson(route('feedback.store'), feedbackInput())
        ->assertCreated()
        ->assertExactJson(['message' => 'شكرًا لك. أُرسلت ملاحظاتك.']);

    $feedback = Feedback::withoutWorkspaceScope()->sole();

    expect($feedback->only(['workspace_id', 'user_id', 'category', 'message', 'url', 'locale']))->toBe([
        'workspace_id' => $this->workspace->id,
        'user_id' => $this->owner->id,
        'category' => FeedbackCategory::Bug,
        'message' => 'The preview stays blank after I change the theme.',
        'url' => url('/websites?tab=design'),
        'locale' => 'ar',
    ]);

    $other = Workspace::factory()->create();

    expect(app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): int => Feedback::query()->count()))->toBe(0);
});

it('goes back to the page with a thank-you without JavaScript', function (): void {
    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'en')
        ->from(route('websites.index'))
        ->post(route('feedback.store'), feedbackInput())
        ->assertRedirect(route('websites.index'))
        ->assertSessionHas('status', 'Thank you. Your feedback was sent.');

    expect(Feedback::withoutWorkspaceScope()->count())->toBe(1);
});

it('keeps only addresses of this app', function (Closure $url): void {
    $this->actingAs($this->owner)->postJson(route('feedback.store'), feedbackInput(['url' => $url()]))->assertCreated();

    expect(Feedback::withoutWorkspaceScope()->sole()->url)->toBeNull();
})->with([
    'another site' => [fn (): string => 'https://evil.example/phish'],
    'a look-alike host' => [fn (): string => url('/').'.evil.example/x'],
    'a script' => [fn (): string => 'javascript:alert(1)'],
]);

it('needs a known type and a message', function (array $overrides, string $field): void {
    $this->actingAs($this->owner)
        ->from(route('dashboard'))
        ->post(route('feedback.store'), feedbackInput($overrides))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrorsIn('feedback', $field);

    $this->actingAs($this->owner)->postJson(route('feedback.store'), feedbackInput($overrides))->assertJsonValidationErrors($field);

    expect(Feedback::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'unknown type' => [['category' => 'praise'], 'feedback.category'],
    'no message' => [['message' => '  '], 'feedback.message'],
    'message too long' => [['message' => str_repeat('a', 2001)], 'feedback.message'],
]);

it('takes ten messages an hour from one person', function (): void {
    config(['beta.feedback_per_hour' => 10]);

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($this->owner)->postJson(route('feedback.store'), feedbackInput())->assertCreated();
    }

    $this->actingAs($this->owner)->postJson(route('feedback.store'), feedbackInput())->assertTooManyRequests();

    $this->actingAs(User::query()->findOrFail(Workspace::factory()->create()->owner_id))
        ->postJson(route('feedback.store'), feedbackInput())
        ->assertCreated();

    expect(Feedback::withoutWorkspaceScope()->count())->toBe(11);
});

it('is for signed-in owners only', function (): void {
    $this->post(route('feedback.store'), feedbackInput())->assertRedirect(route('login'));

    expect(Feedback::withoutWorkspaceScope()->exists())->toBeFalse();
});
