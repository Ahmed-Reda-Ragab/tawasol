<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Platform\Enums\WaitlistStatus;
use App\Modules\Platform\Mail\BetaWelcomeMail;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Models\WaitlistEntry;
use App\Modules\Platform\Services\BetaGate;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    Mail::fake();
});

/**
 * A complete sign-up, with any field overridden.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function betaSignUpInput(array $overrides = []): array
{
    return [
        'name' => 'Mona Elsayed',
        'email' => 'mona@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
        ...$overrides,
    ];
}

/**
 * The sign-up link a waitlist approval emails for the invite.
 */
function betaSignUpLink(BetaInvite $invite): string
{
    return URL::temporarySignedRoute('register', now()->addDays(14), [BetaGate::QUERY => $invite->code]);
}

describe('open mode', function (): void {
    it('asks for no invite code, and the account is not a beta account', function (): void {
        $this->get(route('register'))->assertOk()->assertDontSee('name="invite_code"', false);

        $this->post(route('register.store'), betaSignUpInput())->assertRedirect('/onboarding');

        expect(Workspace::query()->sole()->beta_joined_at)->toBeNull();
        Mail::assertNotQueued(BetaWelcomeMail::class);
    });
});

describe('invite mode', function (): void {
    beforeEach(function (): void {
        config(['beta.mode' => 'invite']);
    });

    it('asks for the invite code, filled in from the link', function (): void {
        $this->withHeader('Accept-Language', 'en')
            ->get(route('register', ['invite' => 'abcd-efgh']))
            ->assertOk()
            ->assertSeeText('Tawasol is in private beta. Enter your invite code to create your account.')
            ->assertSee('name="invite_code"', false)
            ->assertSee('value="ABCD-EFGH"', false);
    });

    it('creates no account without a code that works', function (Closure $code, string $message): void {
        $invite = BetaInvite::factory()->expired()->create(['code' => 'OLD-CODE']);
        BetaInvite::factory()->exhausted()->create(['code' => 'FULL-CODE']);

        $this->withHeader('Accept-Language', 'en')
            ->from(route('register'))
            ->post(route('register.store'), betaSignUpInput(['invite_code' => $code()]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['invite_code' => $message]);

        expect(User::query()->exists())->toBeFalse()
            ->and(Workspace::query()->exists())->toBeFalse()
            ->and($invite->fresh()->used_count)->toBe(0)
            ->and(BetaInvite::query()->where('code', 'FULL-CODE')->sole()->used_count)->toBe(5);
        $this->assertGuest();
    })->with([
        'no code' => [fn (): string => '', 'The invite code field is required.'],
        'unknown code' => [fn (): string => 'NOPE-NOPE', 'This invite code is not valid. Check it and try again.'],
        'expired code' => [fn (): string => 'OLD-CODE', 'This invite code has expired.'],
        'used-up code' => [fn (): string => 'FULL-CODE', 'This invite code has already been used.'],
    ]);

    it('creates the account with a good code, uses the code once and puts the workspace in the beta', function (): void {
        $invite = BetaInvite::factory()->create(['code' => 'WELCOME-2027', 'max_uses' => 3]);

        $this->post(route('register.store'), betaSignUpInput(['invite_code' => ' welcome-2027 ']))->assertRedirect('/onboarding');

        $workspace = Workspace::query()->sole();

        expect($invite->fresh()->used_count)->toBe(1)
            ->and($workspace->beta_joined_at)->not->toBeNull()
            ->and($workspace->toContext()->beta)->toBeTrue();
        $this->assertAuthenticatedAs(User::query()->sole());
    });

    it('lets a single-use code create one account only', function (): void {
        BetaInvite::factory()->singleUse()->create(['code' => 'ONCE-ONLY']);

        $this->post(route('register.store'), betaSignUpInput(['invite_code' => 'ONCE-ONLY']))->assertRedirect('/onboarding');
        auth()->logout();

        $this->post(route('register.store'), betaSignUpInput(['invite_code' => 'ONCE-ONLY', 'email' => 'sara@example.com']))
            ->assertSessionHasErrors('invite_code');

        expect(User::query()->pluck('email')->all())->toBe(['mona@example.com'])
            ->and(BetaInvite::query()->sole()->used_count)->toBe(1);
    });

    it('takes the code inside the sign-up transaction, so a failed sign-up gives the use back', function (): void {
        $invite = BetaInvite::factory()->singleUse()->create(['code' => 'ONCE-ONLY']);
        app()->instance(ProvisionsWorkspaces::class, new class implements ProvisionsWorkspaces
        {
            public function provisionFor(User $owner, string $name): WorkspaceContext
            {
                throw new RuntimeException('Workspace storage is down.');
            }
        });

        expect(fn () => $this->withoutExceptionHandling()->post(route('register.store'), betaSignUpInput(['invite_code' => 'ONCE-ONLY'])))
            ->toThrow(RuntimeException::class);

        expect($invite->fresh()->used_count)->toBe(0)
            ->and(User::query()->exists())->toBeFalse();
    });

    it('gives the last use to only one of two sign-ups that race for it', function (): void {
        $invite = BetaInvite::factory()->singleUse()->create(['code' => 'LAST-SEAT']);
        $levelsAtRead = [];

        DB::listen(function (QueryExecuted $query) use ($invite, &$levelsAtRead): void {
            if ($levelsAtRead !== [] || ! str_starts_with(strtolower($query->sql), 'select') || ! str_contains($query->sql, 'beta_invites')) {
                return;
            }

            $levelsAtRead[] = DB::transactionLevel();
            DB::table('beta_invites')->where('id', $invite->id)->update(['used_count' => 1]);
        });

        $this->withHeader('Accept-Language', 'en')
            ->post(route('register.store'), betaSignUpInput(['invite_code' => 'LAST-SEAT']))
            ->assertSessionHasErrors(['invite_code' => 'This invite code has already been used.']);

        expect($levelsAtRead)->toHaveCount(1)
            ->and($levelsAtRead[0])->toBeGreaterThan(DB::transactionLevel())
            ->and(User::query()->exists())->toBeFalse()
            ->and(Workspace::query()->exists())->toBeFalse();
    });

    it('queues the beta welcome email once, in the language the owner signed up in', function (string $locale, string $subject): void {
        BetaInvite::factory()->create(['code' => 'WELCOME-2027']);

        $this->withHeader('Accept-Language', $locale)
            ->post(route('register.store'), betaSignUpInput(['invite_code' => 'WELCOME-2027']));

        Mail::assertQueuedCount(1);
        Mail::assertQueued(BetaWelcomeMail::class, fn (BetaWelcomeMail $mail): bool => $mail->hasTo('mona@example.com')
            && $mail->locale === $locale
            && $mail->envelope()->subject === $subject);
    })->with([
        'Arabic' => ['ar', 'مرحبًا بك في النسخة التجريبية من تواصل'],
        'English' => ['en', 'Welcome to the Tawasol beta'],
    ]);

    it('names the last day of the free Pro plan in the welcome email when there is one', function (): void {
        $withDate = (new BetaWelcomeMail(CarbonImmutable::parse('2027-06-30', 'UTC')))->locale('en')->render();
        $withoutDate = (new BetaWelcomeMail)->locale('ar')->render();

        expect($withDate)->toContain('Until June 30, 2027, your workspace has every Pro feature at no cost.')
            ->and($withoutDate)->toContain('خلال المرحلة التجريبية، تحصل مساحة عملك على جميع مزايا الباقة الاحترافية دون مقابل.');
    });

    it('has no waitlist', function (): void {
        $this->post(route('waitlist.store'), ['name' => 'Sara', 'email' => 'sara@example.com', 'profession' => 'Designer'])->assertNotFound();
        $this->get(route('waitlist.show'))->assertNotFound();
    });
});

describe('waitlist mode', function (): void {
    beforeEach(function (): void {
        config(['beta.mode' => 'waitlist']);
    });

    it('shows the waitlist form instead of the account form', function (): void {
        $this->withHeader('Accept-Language', 'en')
            ->get(route('register'))
            ->assertOk()
            ->assertSeeText('Join the waitlist')
            ->assertSee('action="'.route('waitlist.store').'"', false)
            ->assertDontSee('name="password"', false);
    });

    it('puts the person on the waitlist in their language and creates no account', function (): void {
        $this->withHeader('Accept-Language', 'ar')
            ->post(route('waitlist.store'), ['name' => 'سارة علي', 'email' => 'Sara@Example.com', 'profession' => 'مصممة'])
            ->assertRedirect(route('waitlist.show'));

        $this->withHeader('Accept-Language', 'ar')->get(route('waitlist.show'))->assertOk()->assertSeeText('أنت على القائمة');

        expect(WaitlistEntry::query()->sole()->only(['name', 'email', 'profession', 'locale', 'status']))->toBe([
            'name' => 'سارة علي',
            'email' => 'sara@example.com',
            'profession' => 'مصممة',
            'locale' => 'ar',
            'status' => WaitlistStatus::Waiting,
        ])->and(User::query()->exists())->toBeFalse();
    });

    it('keeps one entry per email and says thanks either way', function (): void {
        WaitlistEntry::factory()->create(['email' => 'sara@example.com', 'name' => 'Sara']);

        $this->post(route('waitlist.store'), ['name' => 'Someone else', 'email' => 'SARA@example.com', 'profession' => 'Lawyer'])
            ->assertRedirect(route('waitlist.show'));

        expect(WaitlistEntry::query()->sole()->name)->toBe('Sara');
    });

    it('needs a name, an email and a profession', function (string $field): void {
        $this->post(route('waitlist.store'), [...['name' => 'Sara', 'email' => 'sara@example.com', 'profession' => 'Designer'], $field => ''])
            ->assertSessionHasErrors($field);

        expect(WaitlistEntry::query()->exists())->toBeFalse();
    })->with(['name', 'email', 'profession']);

    it('thanks a bot that fills the hidden field, and stores nothing', function (): void {
        $this->post(route('waitlist.store'), ['name' => 'Sara', 'email' => 'sara@example.com', 'profession' => 'Designer', 'company_website' => 'https://spam.example'])
            ->assertRedirect(route('waitlist.show'));

        expect(WaitlistEntry::query()->exists())->toBeFalse();
    });

    it('still needs a code to create an account', function (): void {
        $this->post(route('register.store'), betaSignUpInput())->assertSessionHasErrors('invite_code');

        expect(User::query()->exists())->toBeFalse();
    });

    it('opens the account form from an invitation link, with the code and the person\'s details', function (): void {
        $invite = BetaInvite::factory()->singleUse()->create();
        WaitlistEntry::factory()->create(['email' => 'sara@example.com', 'name' => 'Sara Ali', 'invite_id' => $invite->id, 'status' => WaitlistStatus::Invited]);

        $this->get(betaSignUpLink($invite))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('value="'.$invite->code.'"', false)
            ->assertSee('value="sara@example.com"', false)
            ->assertSee('value="Sara Ali"', false);

        $this->post(route('register.store'), betaSignUpInput(['email' => 'sara@example.com', 'invite_code' => $invite->code]))->assertRedirect('/onboarding');

        expect($invite->fresh()->used_count)->toBe(1)
            ->and(Workspace::query()->sole()->beta_joined_at)->not->toBeNull();
    });

    it('shows the waitlist with a notice for a link that was changed, has expired or was used', function (Closure $link, string $notice): void {
        $invite = BetaInvite::factory()->singleUse()->create(['code' => 'SEAT-1234']);
        BetaInvite::factory()->singleUse()->exhausted()->create(['code' => 'USED-1234']);

        $this->withHeader('Accept-Language', 'en')
            ->get($link($invite))
            ->assertOk()
            ->assertSeeText($notice)
            ->assertDontSee('name="password"', false);
    })->with([
        'changed code' => [fn (BetaInvite $invite): string => str_replace('SEAT-1234', 'SEAT-9999', betaSignUpLink($invite)), 'This invitation link has expired or is not valid.'],
        'expired link' => [fn (): string => URL::temporarySignedRoute('register', now()->subMinute(), [BetaGate::QUERY => 'SEAT-1234']), 'This invitation link has expired or is not valid.'],
        'used invite' => [fn (): string => URL::temporarySignedRoute('register', now()->addDay(), [BetaGate::QUERY => 'USED-1234']), 'This invitation has already been used.'],
    ]);
});
