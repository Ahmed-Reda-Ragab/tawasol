<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\Support\ParseMultipartBodies;
use Tests\Support\WorkspaceIsolation;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

/*
 * Browser tests (tests/Browser, pestphp/pest-plugin-browser with Playwright's Chromium) wait up
 * to 10 seconds for an element: the editor and the public site build their pages with Alpine.
 * The plugin's server leaves multipart bodies unread, so ParseMultipartBodies reads them first.
 */
pest()->browser()->timeout(10000);

pest()->beforeEach(function (): void {
    /** @var HttpKernel $kernel */
    $kernel = app(HttpKernelContract::class);
    $kernel->prependMiddleware(ParseMultipartBodies::class);
})->in('Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Makes the given workspace (or a new one) current for the rest of the test,
 * the way SetCurrentWorkspace does for a dashboard request.
 */
function enterWorkspace(?Workspace $workspace = null): Workspace
{
    $workspace ??= Workspace::factory()->create();

    app(CurrentWorkspace::class)->set($workspace->toContext());

    return $workspace;
}

/**
 * Renders a Blade template during a real web request whose session holds the
 * input of a failed submit, the way old() sees it after a validation redirect.
 *
 * @param  array<string, mixed>  $oldInput
 */
function renderAfterFailedSubmit(string $template, array $oldInput): string
{
    Route::middleware('web')->get('/_test/render', fn (): string => Blade::render($template));

    return (string) test()->withSession(['_old_input' => $oldInput])->get('/_test/render')->getContent();
}

/**
 * Start an isolation check for a workspace-owned resource (Tests\Support\WorkspaceIsolation).
 *
 * @param  Closure(): Model  $makeRecord  runs inside the owning workspace
 */
function workspaceIsolation(Closure $makeRecord): WorkspaceIsolation
{
    return new WorkspaceIsolation(test()->target, $makeRecord);
}

/**
 * Sign in as Tawasol staff who passes every admin check: two-step
 * verification on and the password just confirmed (EnsureAdminAccess).
 */
function signInAsStaff(): User
{
    $staff = User::factory()->staff()->withTwoFactor()->create(['locale' => 'en']);
    test()->actingAs($staff)->withSession(['auth.password_confirmed_at' => time()]);

    return $staff;
}
