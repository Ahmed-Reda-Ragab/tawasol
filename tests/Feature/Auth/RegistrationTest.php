<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Enums\WorkspaceRole;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\WorkspaceContext;
use Illuminate\Support\Facades\Http;

/**
 * @return array{name: string, email: string, password: string, password_confirmation: string}
 */
function registration(): array
{
    return [
        'name' => 'Mona Elsayed',
        'email' => 'mona@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
    ];
}

it('shows the registration screen', function (): void {
    $this->withHeader('Accept-Language', 'ar')
        ->get(route('register'))
        ->assertOk()
        ->assertSeeText('أنشئ حسابك');
});

it('creates the account, signs the user in and keeps the sign-up language', function (string $acceptLanguage): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->post(route('register.store'), [
            'name' => 'Mona Elsayed',
            'email' => 'Mona@Example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ])
        ->assertRedirect('/onboarding');

    $user = User::query()->sole();

    expect($user->email)->toBe('mona@example.com')
        ->and($user->locale)->toBe($acceptLanguage)
        ->and($user->email_verified_at)->toBeNull();

    $this->assertAuthenticatedAs($user);
})->with(['ar', 'en']);

it('gives the new user their own workspace in the language they signed up in', function (): void {
    $this->withHeader('Accept-Language', 'en')->post(route('register.store'), registration());

    $user = User::query()->sole();
    $workspace = Workspace::query()->sole();

    expect($workspace->owner_id)->toBe($user->id)
        ->and($workspace->name)->toBe('Mona Elsayed')
        ->and($workspace->default_locale)->toBe('en')
        ->and($workspace->members()->sole()->only(['user_id', 'role']))->toBe(['user_id' => $user->id, 'role' => WorkspaceRole::Owner])
        ->and($user->current_workspace_id)->toBe($workspace->id);
});

it('creates no account when the workspace cannot be created', function (): void {
    app()->instance(ProvisionsWorkspaces::class, new class implements ProvisionsWorkspaces
    {
        public function provisionFor(User $owner, string $name): WorkspaceContext
        {
            throw new RuntimeException('Workspace storage is down.');
        }
    });

    expect(fn () => $this->withoutExceptionHandling()->post(route('register.store'), registration()))
        ->toThrow(RuntimeException::class, 'Workspace storage is down.');

    expect(User::query()->exists())->toBeFalse();
    $this->assertGuest();
});

it('rejects an email that is already registered, whatever its case', function (): void {
    User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Mona',
        'email' => 'MONA@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
    ])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

it('requires a password of at least 8 characters, typed twice', function (array $passwords): void {
    $this->post(route('register.store'), [
        'name' => 'Mona',
        'email' => 'mona@example.com',
        ...$passwords,
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
})->with([
    'too short' => [['password' => 'short', 'password_confirmation' => 'short']],
    'not confirmed' => [['password' => 'secret-password', 'password_confirmation' => 'other-password']],
]);

it('refuses a password known from a data breach when the check is on', function (): void {
    config(['security.passwords.uncompromised' => true]);
    $hash = strtoupper(sha1('secret-password'));
    Http::fake(['api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n")]);

    $this->withHeader('Accept-Language', 'en')
        ->post(route('register.store'), registration())
        ->assertSessionHasErrors(['password' => __('validation.password.uncompromised', ['attribute' => 'password'], 'en')]);

    $this->assertGuest();
});

it('accepts the password when the breach check cannot answer', function (): void {
    config(['security.passwords.uncompromised' => true]);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 503)]);

    $this->post(route('register.store'), registration())->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

it('sends no password data anywhere while the breach check is off', function (): void {
    config(['security.passwords.uncompromised' => false]);
    Http::fake();

    $this->post(route('register.store'), registration())->assertSessionHasNoErrors();

    Http::assertNothingSent();
});

it('asks the new user to agree to the terms and the privacy policy, linking both', function (): void {
    $this->withHeader('Accept-Language', 'en')
        ->get(route('register'))
        ->assertOk()
        ->assertSee('name="terms"', false)
        ->assertSee('href="'.route('legal.show', 'terms').'"', false)
        ->assertSee('href="'.route('legal.show', 'privacy').'"', false);

    $this->withHeader('Accept-Language', 'en')
        ->post(route('register.store'), [...registration(), 'terms' => null])
        ->assertSessionHasErrors(['terms' => __('legal.signup.required', [], 'en')]);

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('keeps when the user agreed to the terms, and which version', function (): void {
    config(['legal.version' => '2027-02']);
    $this->freezeSecond();

    $this->post(route('register.store'), registration())->assertRedirect();

    $user = User::query()->sole();

    expect($user->terms_version)->toBe('2027-02')
        ->and($user->terms_accepted_at?->equalTo(now()))->toBeTrue();
});
