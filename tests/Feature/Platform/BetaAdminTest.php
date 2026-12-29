<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Platform\Enums\FeedbackCategory;
use App\Modules\Platform\Enums\WaitlistStatus;
use App\Modules\Platform\Mail\BetaInvitationMail;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Models\Feedback;
use App\Modules\Platform\Models\WaitlistEntry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    Mail::fake();
});

/**
 * Feedback sent from the given workspace.
 *
 * @param  array<string, mixed>  $attributes
 */
function betaAdminFeedback(Workspace $workspace, array $attributes = []): Feedback
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): Feedback => Feedback::factory()->create([
        'user_id' => $workspace->owner_id,
        ...$attributes,
    ]));
}

it('keeps the beta screens from everyone but staff', function (string $method, Closure $uri): void {
    $invite = BetaInvite::factory()->create(['max_uses' => 5]);
    $entry = WaitlistEntry::factory()->create();
    $data = ['max_uses' => 9, 'note' => 'Changed'];

    $this->call($method, $uri($invite, $entry), $data)->assertRedirect(route('login'));

    $this->actingAs(Workspace::factory()->create()->owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->call($method, $uri($invite, $entry), $data)
        ->assertNotFound();

    expect(BetaInvite::query()->sole()->max_uses)->toBe(5)
        ->and($entry->fresh()->status)->toBe(WaitlistStatus::Waiting)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
    Mail::assertNothingQueued();
})->with([
    'invite codes' => ['GET', fn (): string => route('admin.invites.index')],
    'new code form' => ['GET', fn (): string => route('admin.invites.create')],
    'create a code' => ['POST', fn (): string => route('admin.invites.store')],
    'edit a code' => ['GET', fn (BetaInvite $invite): string => route('admin.invites.edit', $invite)],
    'change a code' => ['PUT', fn (BetaInvite $invite): string => route('admin.invites.update', $invite)],
    'withdraw a code' => ['DELETE', fn (BetaInvite $invite): string => route('admin.invites.destroy', $invite)],
    'waitlist' => ['GET', fn (): string => route('admin.waitlist.index')],
    'invite from the waitlist' => ['POST', fn (BetaInvite $invite, WaitlistEntry $entry): string => route('admin.waitlist.invitation.store', $entry)],
    'feedback' => ['GET', fn (): string => route('admin.feedback.index')],
]);

it('lists the invite codes with their uses, last day and note', function (): void {
    BetaInvite::factory()->create(['code' => 'FRIENDS-2027', 'max_uses' => 10, 'used_count' => 4, 'note' => 'Friends and family']);
    BetaInvite::factory()->expired()->create(['code' => 'OLD-CODE']);
    signInAsStaff();

    $this->get(route('admin.invites.index'))
        ->assertOk()
        ->assertSeeText('Sign-up is open: anyone can create an account')
        ->assertSeeText('FRIENDS-2027')
        ->assertSeeText('4 of 10')
        ->assertSeeText('Friends and family')
        ->assertSeeText('OLD-CODE')
        ->assertSeeText('Expired');
});

it('creates a code, made up or chosen, and audits it', function (array $input, ?string $code): void {
    $staff = signInAsStaff();

    $this->post(route('admin.invites.store'), ['max_uses' => '20', 'expires_on' => now()->addMonth()->toDateString(), 'note' => ' Lawyers ', ...$input])
        ->assertRedirect(route('admin.invites.index'))
        ->assertSessionHas('status');

    $invite = BetaInvite::query()->sole();
    $entry = AdminAuditLog::query()->sole();

    expect($invite->code)->toBe($code ?? $invite->code)
        ->and($invite->code)->toMatch('/^[A-Z0-9-]{4,32}$/')
        ->and($invite->only(['max_uses', 'used_count', 'note', 'created_by']))->toBe(['max_uses' => 20, 'used_count' => 0, 'note' => 'Lawyers', 'created_by' => $staff->id])
        ->and($invite->expires_at?->toDateTimeString())->toBe(now()->addMonth()->endOfDay()->toDateTimeString())
        ->and($entry->only(['actor_id', 'action', 'subject_type', 'subject_id']))->toBe([
            'actor_id' => $staff->id,
            'action' => 'beta_invite.created',
            'subject_type' => 'beta_invite',
            'subject_id' => $invite->id,
        ]);
})->with([
    'made up' => [[], null],
    'chosen' => [['code' => 'lawyers-2027'], 'LAWYERS-2027'],
]);

it('refuses a code it cannot use', function (array $input, string $field): void {
    BetaInvite::factory()->create(['code' => 'TAKEN-CODE']);
    signInAsStaff();

    $this->post(route('admin.invites.store'), ['max_uses' => '5', ...$input])->assertSessionHasErrors($field);

    expect(BetaInvite::query()->count())->toBe(1)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
})->with([
    'taken code' => [['code' => 'taken-code'], 'code'],
    'code with symbols' => [['code' => 'NOT_A_CODE!'], 'code'],
    'no uses' => [['max_uses' => '0'], 'max_uses'],
    'last day in the past' => [['expires_on' => '2020-01-01'], 'expires_on'],
]);

it('changes a code\'s uses, last day and note, and audits what changed', function (): void {
    $invite = BetaInvite::factory()->create(['code' => 'FRIENDS-2027', 'max_uses' => 5, 'used_count' => 2]);
    $staff = signInAsStaff();

    $this->get(route('admin.invites.edit', $invite))->assertOk()->assertSeeText('Invite code FRIENDS-2027');

    $this->put(route('admin.invites.update', $invite), ['code' => 'OTHER-CODE', 'max_uses' => '8', 'expires_on' => '', 'note' => 'Second wave'])
        ->assertRedirect(route('admin.invites.index'));

    expect($invite->fresh()->only(['code', 'max_uses', 'used_count', 'note']))->toBe(['code' => 'FRIENDS-2027', 'max_uses' => 8, 'used_count' => 2, 'note' => 'Second wave'])
        ->and(AdminAuditLog::query()->sole()->only(['actor_id', 'action', 'subject_id']))->toBe(['actor_id' => $staff->id, 'action' => 'beta_invite.updated', 'subject_id' => $invite->id]);

    $this->get(route('admin.invites.edit', $invite))->assertOk()->assertSeeText($staff->name);
});

it('keeps the uses at or above the uses already taken', function (): void {
    $invite = BetaInvite::factory()->create(['max_uses' => 5, 'used_count' => 3]);
    signInAsStaff();

    $this->withHeader('Accept-Language', 'en')
        ->put(route('admin.invites.update', $invite), ['max_uses' => '2'])
        ->assertSessionHasErrors(['max_uses' => 'The code has already been used 3 times. The number of uses cannot be lower.']);

    expect($invite->fresh()->max_uses)->toBe(5);
});

it('withdraws a code and audits it', function (): void {
    $invite = BetaInvite::factory()->create(['code' => 'FRIENDS-2027']);
    $staff = signInAsStaff();

    $this->delete(route('admin.invites.destroy', $invite))->assertRedirect(route('admin.invites.index'));

    expect(BetaInvite::query()->exists())->toBeFalse()
        ->and(AdminAuditLog::query()->sole()->only(['actor_id', 'action', 'subject_type', 'subject_id']))->toBe([
            'actor_id' => $staff->id,
            'action' => 'beta_invite.deleted',
            'subject_type' => 'beta_invite',
            'subject_id' => $invite->id,
        ]);
});

it('shows the people still waiting first, oldest first, and filters by status', function (): void {
    WaitlistEntry::factory()->create(['name' => 'Second in line', 'created_at' => now()->subDay()]);
    WaitlistEntry::factory()->create(['name' => 'First in line', 'created_at' => now()->subDays(3)]);
    WaitlistEntry::factory()->create(['name' => 'Already invited', 'status' => WaitlistStatus::Invited]);
    signInAsStaff();

    $this->get(route('admin.waitlist.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['First in line', 'Second in line'])
        ->assertDontSeeText('Already invited');

    $this->get(route('admin.waitlist.index', ['status' => 'invited']))->assertOk()->assertSeeText('Already invited')->assertDontSeeText('First in line');
    $this->get(route('admin.waitlist.index', ['status' => 'all']))->assertOk()->assertSeeText('Already invited')->assertSeeText('First in line');
});

it('invites someone from the waitlist with a single-use signed link in their language, and audits it', function (): void {
    $this->freezeSecond();
    $entry = WaitlistEntry::factory()->create(['email' => 'sara@example.com', 'locale' => 'ar']);
    $staff = signInAsStaff();

    $this->from(route('admin.waitlist.index'))
        ->post(route('admin.waitlist.invitation.store', $entry))
        ->assertRedirect(route('admin.waitlist.index'))
        ->assertSessionHas('status', 'Invitation sent to sara@example.com.');

    $entry->refresh();
    $invite = BetaInvite::query()->sole();

    expect($entry->status)->toBe(WaitlistStatus::Invited)
        ->and($entry->only(['invite_id', 'approved_by']))->toBe(['invite_id' => $invite->id, 'approved_by' => $staff->id])
        ->and($invite->only(['max_uses', 'used_count']))->toBe(['max_uses' => 1, 'used_count' => 0])
        ->and($invite->expires_at?->toDateTimeString())->toBe(now()->addDays(14)->toDateTimeString())
        ->and(AdminAuditLog::query()->sole()->only(['actor_id', 'action', 'subject_type', 'subject_id']))->toBe([
            'actor_id' => $staff->id,
            'action' => 'waitlist.approved',
            'subject_type' => 'waitlist_entry',
            'subject_id' => $entry->id,
        ]);

    Mail::assertQueued(BetaInvitationMail::class, function (BetaInvitationMail $mail) use ($invite): bool {
        $link = Request::create($mail->link);

        return $mail->hasTo('sara@example.com')
            && $mail->locale === 'ar'
            && $link->query('invite') === $invite->code
            && $link->getPathInfo() === '/register'
            && $link->hasValidSignature()
            && $mail->envelope()->subject === 'دعوتك إلى النسخة التجريبية من تواصل';
    });
});

it('sends a new link when inviting again, and the old unused code stops working', function (): void {
    $old = BetaInvite::factory()->singleUse()->create();
    $entry = WaitlistEntry::factory()->create(['status' => WaitlistStatus::Invited, 'invite_id' => $old->id]);
    signInAsStaff();

    $this->post(route('admin.waitlist.invitation.store', $entry))->assertSessionHas('status', fn (string $status): bool => str_starts_with($status, 'A new invitation was sent'));

    expect(BetaInvite::query()->whereKey($old->id)->exists())->toBeFalse()
        ->and($entry->fresh()->invite_id)->toBe(BetaInvite::query()->sole()->id)
        ->and(AdminAuditLog::query()->sole()->meta['resent'])->toBeTrue();
    Mail::assertQueuedCount(1);
});

it('shows staff every workspace\'s feedback, newest first, and filters by type', function (): void {
    $mona = Workspace::factory()->create(['name' => 'Studio Mona']);
    $sara = Workspace::factory()->create(['name' => 'Sara Law']);
    betaAdminFeedback($mona, ['category' => FeedbackCategory::Bug, 'message' => 'The preview does not load.', 'created_at' => now()->subHour()]);
    betaAdminFeedback($sara, ['category' => FeedbackCategory::Idea, 'message' => 'Let me add a price list.', 'url' => 'http://localhost/websites']);
    signInAsStaff();

    $this->get(route('admin.feedback.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Let me add a price list.', 'The preview does not load.'])
        ->assertSeeText('Studio Mona')
        ->assertSeeText('Sara Law')
        ->assertSeeText(User::query()->findOrFail($sara->owner_id)->email)
        ->assertSeeText('http://localhost/websites');

    $this->get(route('admin.feedback.index', ['category' => 'bug']))
        ->assertOk()
        ->assertSeeText('The preview does not load.')
        ->assertDontSeeText('Let me add a price list.');
});
