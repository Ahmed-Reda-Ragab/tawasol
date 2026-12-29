<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Events\WorkspacePurging;
use App\Modules\Workspace\Mail\WorkspaceDeletionRequestedMail;
use App\Modules\Workspace\Mail\WorkspacePurgedMail;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = Workspace::factory()->create(['name' => 'Studio Sara']);
    $this->owner = $this->workspace->owner;
    $this->owner->forceFill(['locale' => 'en', 'timezone' => 'Africa/Cairo'])->save();
    $this->actingAs($this->owner);
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inWorkspaceDeletionWorkspace(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * A published website at "sara", built with the actions.
 */
function workspaceDeletionWebsite(): Website
{
    return inWorkspaceDeletionWorkspace(function (): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create();

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::Arabic->locales());
        $website->update(['slug' => 'sara']);
        app(PublishWebsite::class)->handle($website, test()->owner);

        return $website;
    });
}

function askToDeleteWorkspace(): void
{
    test()->post(route('settings.workspace.deletion.store'), ['password' => 'password'])
        ->assertRedirect(route('settings.account'))
        ->assertSessionHas('status');
}

it('starts a 14-day grace period when the owner confirms with their password, audits it and emails them', function (): void {
    $this->freezeSecond();

    askToDeleteWorkspace();

    $workspace = $this->workspace->fresh();
    expect($workspace->deletion_requested_at?->equalTo(now()))->toBeTrue()
        ->and($workspace->deletion_requested_by)->toBe($this->owner->id)
        ->and($workspace->purge_after?->equalTo(now()->addDays(14)))->toBeTrue();

    $audit = AdminAuditLog::query()->sole();
    expect($audit->action)->toBe('workspace.deletion_requested')
        ->and($audit->actor_id)->toBe($this->owner->id)
        ->and($audit->subject_type)->toBe('workspace')
        ->and($audit->subject_id)->toBe($this->workspace->id)
        ->and($audit->meta)->toEqual(['purge_after' => now()->addDays(14)->toIso8601ZuluString()]);

    Mail::assertQueued(WorkspaceDeletionRequestedMail::class, function (WorkspaceDeletionRequestedMail $mail): bool {
        $mail->assertSeeInHtml('Studio Sara')->assertSeeInHtml('your Tawasol account will be deleted with it');

        return $mail->hasTo($this->owner->email) && $mail->deletesAccount;
    });
});

it('refuses a wrong password and changes nothing', function (): void {
    $this->from(route('settings.account'))
        ->post(route('settings.workspace.deletion.store'), ['password' => 'not-my-password'])
        ->assertRedirect(route('settings.account'))
        ->assertSessionHasErrorsIn('workspaceDeletion', 'password');

    expect($this->workspace->fresh()->isPendingDeletion())->toBeFalse()
        ->and(AdminAuditLog::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('lets only the owner delete the workspace or keep it', function (): void {
    $member = User::factory()->create(['current_workspace_id' => $this->workspace->id]);
    WorkspaceMember::factory()->create(['workspace_id' => $this->workspace->id, 'user_id' => $member->id]);

    $this->actingAs($member)->get(route('settings.account'))->assertOk()->assertDontSee(route('settings.workspace.deletion.store'));
    $this->actingAs($member)->post(route('settings.workspace.deletion.store'), ['password' => 'password'])->assertForbidden();
    $this->actingAs($member)->delete(route('settings.workspace.deletion.destroy'))->assertForbidden();

    expect($this->workspace->fresh()->isPendingDeletion())->toBeFalse();
});

it('only ever deletes or keeps the workspace the owner is signed in to', function (): void {
    $other = Workspace::factory()->create();

    $this->actingAs($other->owner)->post(route('settings.workspace.deletion.store'), ['password' => 'password'])->assertRedirect(route('settings.account'));

    expect($other->fresh()->isPendingDeletion())->toBeTrue()
        ->and($this->workspace->fresh()->isPendingDeletion())->toBeFalse();

    $this->workspace->forceFill(['deletion_requested_at' => now(), 'purge_after' => now()->addDays(14)])->save();
    $this->actingAs($other->owner)->delete(route('settings.workspace.deletion.destroy'))->assertRedirect(route('settings.account'));

    expect($other->fresh()->isPendingDeletion())->toBeFalse()
        ->and($this->workspace->fresh()->isPendingDeletion())->toBeTrue();
});

it('takes the public websites offline at once and back online when the owner keeps the workspace', function (): void {
    workspaceDeletionWebsite();
    $account = route('settings.account');
    $delete = route('settings.workspace.deletion.store');
    $keep = route('settings.workspace.deletion.destroy');
    $page = route('sites.page', ['site' => 'sara']);
    $gone = __('site.status.not_found.message', [], 'ar');

    $this->get($page)->assertOk();

    $this->post($delete, ['password' => 'password'])->assertRedirect($account);

    $this->get($page)->assertNotFound();
    $this->get(route('sites.sitemap', ['site' => 'sara']))->assertNotFound();
    $this->postJson(route('sites.forms.store', ['site' => 'sara']), ['locale' => 'ar'])->assertNotFound()->assertJson(['message' => $gone]);
    $this->postJson(route('sites.clicks.store', ['site' => 'sara']), ['locale' => 'ar'])->assertNotFound()->assertJson(['message' => $gone]);

    $this->delete($keep)->assertRedirect($account)->assertSessionHas('status');

    $this->get($page)->assertOk();
    expect($this->workspace->fresh())
        ->deletion_requested_at->toBeNull()
        ->purge_after->toBeNull()
        ->and(AdminAuditLog::query()->oldest('id')->pluck('action')->all())->toBe(['workspace.deletion_requested', 'workspace.deletion_cancelled']);
});

it('tells the owner on every dashboard page and on the account settings while the deletion is pending', function (): void {
    $this->get(route('settings.account'))
        ->assertOk()
        ->assertSeeText('Delete your account and workspace')
        ->assertSee(route('settings.workspace.deletion.store'));

    askToDeleteWorkspace();
    $date = now('Africa/Cairo')->addDays(14);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('This workspace will be deleted on')
        ->assertSeeText((string) $date->year);
    $this->get(route('settings.account'))
        ->assertOk()
        ->assertSeeText('This workspace is being deleted')
        ->assertSeeText('Keep my workspace')
        ->assertDontSeeText('Delete your account and workspace');
});

it('only deletes the workspace when the owner has another one, and says so', function (): void {
    Workspace::factory()->for($this->owner, 'owner')->create();

    $this->get(route('settings.account'))->assertOk()->assertSeeText('Delete this workspace')->assertDontSeeText('Delete your account and workspace');

    askToDeleteWorkspace();

    Mail::assertQueued(WorkspaceDeletionRequestedMail::class, fn (WorkspaceDeletionRequestedMail $mail): bool => ! $mail->deletesAccount);
});

it('purges a workspace after the grace period: its files, its rows, the owner with their last workspace, and audits it without personal data', function (): void {
    $website = workspaceDeletionWebsite();
    inWorkspaceDeletionWorkspace(function (): void {
        Lead::factory()->for(Contact::factory()->create(['name' => 'Nour Hassan']))->create();
    });
    $other = Workspace::factory()->create();
    $otherContact = inWorkspaceDeletionWorkspace(fn (): Contact => Contact::factory()->create(), $other);
    Storage::disk('local')->put("workspaces/{$this->workspace->id}/upload/photo.jpg", 'original');
    Storage::disk('public')->put("workspaces/{$this->workspace->id}/upload/conversions/photo-640.webp", 'conversion');
    Storage::disk('local')->put("workspaces/{$other->id}/upload/photo.jpg", 'theirs');
    DB::table('sessions')->insert(['id' => 'owner-session', 'user_id' => $this->owner->id, 'payload' => '', 'last_activity' => time()]);
    askToDeleteWorkspace();

    $this->travel(13)->days();
    $this->artisan('workspaces:purge')->expectsOutputToContain('Purged 0 workspace(s).')->assertSuccessful();
    expect(Workspace::query()->whereKey($this->workspace->id)->exists())->toBeTrue();

    $this->travel(1)->days();
    $this->artisan('workspaces:purge')->expectsOutputToContain('Purged 1 workspace(s).')->assertSuccessful();

    expect(Workspace::withTrashed()->whereKey($this->workspace->id)->exists())->toBeFalse()
        ->and(Website::withoutWorkspaceScope()->whereKey($website->id)->exists())->toBeFalse()
        ->and(Contact::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->exists())->toBeFalse()
        ->and(Lead::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($this->owner->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $this->owner->id)->exists())->toBeFalse()
        ->and(Storage::disk('local')->exists("workspaces/{$this->workspace->id}"))->toBeFalse()
        ->and(Storage::disk('public')->exists("workspaces/{$this->workspace->id}"))->toBeFalse()
        ->and(Storage::disk('local')->exists("workspaces/{$other->id}/upload/photo.jpg"))->toBeTrue()
        ->and(Contact::withoutWorkspaceScope()->whereKey($otherContact->id)->exists())->toBeTrue();

    $audits = AdminAuditLog::query()->oldest('id')->get();
    expect($audits->pluck('action')->all())->toBe(['workspace.deletion_requested', 'workspace.purged'])
        ->and($audits->pluck('actor_id')->all())->toBe([null, null])
        ->and($audits->pluck('subject_id')->unique()->all())->toBe([$this->workspace->id])
        ->and($audits[1]->meta)->toEqual(['account_deleted' => true])
        ->and($audits->toJson())->not->toContain($this->owner->email)->not->toContain('Nour Hassan')->not->toContain('Studio Sara');

    Mail::assertQueued(WorkspacePurgedMail::class, function (WorkspacePurgedMail $mail): bool {
        $mail->assertSeeInHtml('Studio Sara')->assertSeeInHtml('your Tawasol account was deleted too');

        return $mail->hasTo($this->owner->email) && $mail->accountDeleted && $mail->locale === 'en';
    });
});

it('keeps the owner account when they have another workspace', function (): void {
    $kept = Workspace::factory()->for($this->owner, 'owner')->create();
    askToDeleteWorkspace();

    $this->travel(15)->days();
    $this->artisan('workspaces:purge')->assertSuccessful();

    expect(Workspace::query()->whereKey($this->workspace->id)->exists())->toBeFalse()
        ->and(Workspace::query()->whereKey($kept->id)->exists())->toBeTrue()
        ->and(User::query()->whereKey($this->owner->id)->exists())->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'workspace.purged')->sole()->meta)->toEqual(['account_deleted' => false]);

    Mail::assertQueued(WorkspacePurgedMail::class, fn (WorkspacePurgedMail $mail): bool => ! $mail->accountDeleted);
});

it('goes on with the other workspaces when one cannot be purged, and tries it again the next day', function (): void {
    $second = Workspace::factory()->create();
    foreach ([$this->workspace, $second] as $workspace) {
        $workspace->forceFill(['deletion_requested_at' => now(), 'purge_after' => now()->addDays(14)])->save();
    }
    Event::listen(WorkspacePurging::class, function (WorkspacePurging $event): void {
        if ($event->workspaceId === $this->workspace->id) {
            throw new RuntimeException('The disk is not reachable.');
        }
    });

    $this->travel(15)->days();
    $this->artisan('workspaces:purge')->expectsOutputToContain('Purged 1 workspace(s).')->assertFailed();

    expect(Workspace::query()->whereKey($this->workspace->id)->exists())->toBeTrue()
        ->and(Workspace::query()->whereKey($second->id)->exists())->toBeFalse();
});

it('runs the purge and the export clean-up every day', function (): void {
    $commands = collect(app(Schedule::class)->events())->map(fn ($event): string => (string) $event->command);

    expect($commands->contains(fn (string $command): bool => str_contains($command, 'workspaces:purge')))->toBeTrue()
        ->and($commands->contains(fn (string $command): bool => str_contains($command, 'workspaces:prune-exports')))->toBeTrue();
});
