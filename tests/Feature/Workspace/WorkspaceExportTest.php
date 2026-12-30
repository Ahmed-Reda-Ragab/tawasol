<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\SpamBlock;
use App\Modules\Crm\Models\Tag;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Models\Skill;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Workspace\Mail\WorkspaceExportReadyMail;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Mail::fake();

    $this->workspace = Workspace::factory()->create(['name' => 'Studio Sara']);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inWorkspaceExportWorkspace(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * Asks for the export (the queue runs at once in tests) and returns the link the owner was emailed.
 */
function requestWorkspaceExport(): string
{
    test()->post(route('settings.data.export.store'))
        ->assertRedirect(route('settings.data'))
        ->assertSessionHas('status');

    $url = null;
    Mail::assertSent(WorkspaceExportReadyMail::class, function (WorkspaceExportReadyMail $mail) use (&$url): bool {
        $url = $mail->downloadUrl;

        return $mail->hasTo(test()->workspace->owner->email);
    });

    return (string) $url;
}

/**
 * The JSON files of the workspace's only export zip, decoded.
 *
 * @return array<string, mixed>
 */
function workspaceExportFiles(Workspace $workspace): array
{
    $zips = Storage::disk('local')->files('workspaces/'.$workspace->id.'/exports');
    expect($zips)->toHaveCount(1);

    $local = tempnam(sys_get_temp_dir(), 'export-test');
    file_put_contents($local, Storage::disk('local')->get($zips[0]));
    $zip = new ZipArchive;
    $zip->open($local);
    $files = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = (string) $zip->getNameIndex($index);
        $files[basename($name, '.json')] = json_decode((string) $zip->getFromName($name), true, flags: JSON_THROW_ON_ERROR);
    }

    $zip->close();
    unlink($local);

    return $files;
}

it('builds a zip with the whole workspace, the form answers decrypted and nothing of another workspace', function (): void {
    inWorkspaceExportWorkspace(function (): void {
        ProfessionalProfile::factory()->create(['name' => ['ar' => 'سارة منصور', 'en' => 'Sara Mansour']]);
        Skill::factory()->create(['name' => ['en' => 'Interior design']]);
        Service::factory()->create(['name' => ['ar' => 'استشارة', 'en' => 'Consultation']]);
        $website = Website::factory()->create(['name' => 'Sara Studio']);
        $page = WebsitePage::factory()->create(['website_id' => $website->id]);
        PageSection::factory()->create(['page_id' => $page->id, 'content' => ['ar' => ['title' => 'مرحبًا بكم']]]);
        $contact = Contact::factory()->create(['name' => 'Nour Hassan', 'email' => 'nour@example.com']);
        $submission = FormSubmission::factory()->create([
            'website_id' => $website->id,
            'contact_id' => $contact->id,
            'answers' => [['key' => 'message', 'label' => 'رسالتك', 'value' => 'أريد موعدًا يوم الأحد', 'type' => 'textarea']],
        ]);
        $lead = Lead::factory()->for($contact)->create(['website_id' => $website->id, 'submission_id' => $submission->id, 'message' => 'أريد موعدًا يوم الأحد']);
        CrmActivity::factory()->create(['lead_id' => $lead->id, 'contact_id' => $contact->id]);
        CrmNote::factory()->create(['contact_id' => $contact->id, 'lead_id' => $lead->id, 'author_id' => $this->workspace->owner_id, 'body' => 'تتصل بعد الخامسة']);
        Appointment::factory()->create(['lead_id' => $lead->id, 'notes' => 'أفضّل الصباح']);
        $tag = Tag::factory()->create(['name' => 'VIP']);
        $lead->tags()->attach($tag->id, ['workspace_id' => $this->workspace->id]);
        SpamBlock::factory()->create(['value' => 'spammer@example.com']);
        SpamBlock::factory()->ip()->create();
        $subscription = Subscription::factory()->create();
        Payment::factory()->paid()->create(['subscription_id' => $subscription->id, 'amount' => 19900]);
    });
    $other = Workspace::factory()->create();
    inWorkspaceExportWorkspace(function (): void {
        Service::factory()->create(['name' => ['en' => 'Other Service']]);
        Contact::factory()->create(['name' => 'Other Visitor']);
        Tag::factory()->create(['name' => 'Other Tag']);
    }, $other);

    requestWorkspaceExport();

    $files = workspaceExportFiles($this->workspace);

    expect(array_keys($files))->toEqualCanonicalizing(['workspace', 'profile', 'services', 'websites', 'directory', 'reviews', 'invites', 'contacts', 'leads', 'activities', 'submissions', 'notes', 'tags', 'taggings', 'appointments', 'blocked_emails', 'subscriptions', 'payments'])
        ->and($files['workspace'])->toMatchArray(['format' => 'tawasol.workspace-export', 'version' => 1])
        ->and($files['workspace']['workspace'])->toMatchArray(['id' => $this->workspace->id, 'name' => 'Studio Sara'])
        ->and($files['profile']['profile']['name'])->toEqual(['ar' => 'سارة منصور', 'en' => 'Sara Mansour'])
        ->and($files['profile']['skills'][0]['name'])->toEqual(['en' => 'Interior design'])
        ->and($files['services'])->toHaveCount(1)
        ->and($files['services'][0]['name'])->toEqual(['ar' => 'استشارة', 'en' => 'Consultation'])
        ->and($files['websites'][0]['name'])->toBe('Sara Studio')
        ->and($files['websites'][0]['pages'][0]['sections'][0]['content'])->toEqual(['ar' => ['title' => 'مرحبًا بكم']])
        ->and($files['contacts'])->toHaveCount(1)
        ->and($files['contacts'][0])->toMatchArray(['name' => 'Nour Hassan', 'email' => 'nour@example.com'])
        ->and($files['leads'][0]['message'])->toBe('أريد موعدًا يوم الأحد')
        ->and($files['activities'])->toHaveCount(1)
        ->and($files['submissions'][0]['answers'])->toEqual([['key' => 'message', 'label' => 'رسالتك', 'value' => 'أريد موعدًا يوم الأحد', 'type' => 'textarea']])
        ->and($files['submissions'][0])->not->toHaveKey('ip_hash')
        ->and($files['contacts'][0])->not->toHaveKey('workspace_id')
        ->and($files['notes'])->toHaveCount(1)
        ->and($files['notes'][0]['body'])->toBe('تتصل بعد الخامسة')
        ->and(array_column($files['tags'], 'name'))->toBe(['VIP'])
        ->and($files['taggings'])->toHaveCount(1)
        ->and($files['taggings'][0])->toMatchArray(['tag_id' => $files['tags'][0]['id'], 'taggable_type' => 'lead'])
        ->and($files['taggings'][0])->not->toHaveKey('workspace_id')
        ->and($files['appointments'])->toHaveCount(1)
        ->and($files['appointments'][0]['notes'])->toBe('أفضّل الصباح')
        ->and(array_column($files['blocked_emails'], 'value'))->toBe(['spammer@example.com'])
        ->and($files['subscriptions'])->toHaveCount(1)
        ->and($files['subscriptions'][0])->toMatchArray(['plan' => 'pro', 'status' => 'active'])
        ->and($files['payments'])->toHaveCount(1)
        ->and($files['payments'][0])->toMatchArray(['plan' => 'pro', 'amount' => 19900, 'status' => 'paid'])
        ->and($files['payments'][0])->not->toHaveKey('workspace_id');
});

it('emails the owner a signed link that downloads the zip, and audits the request, the build and the download', function (): void {
    $url = requestWorkspaceExport();

    $this->get($url)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertDownload('tawasol-export-'.now()->format('Y-m-d').'.zip');

    $audits = AdminAuditLog::query()->oldest('id')->get();
    expect($audits->pluck('action')->all())->toBe(['workspace.export_requested', 'workspace.exported', 'workspace.export_downloaded'])
        ->and($audits->pluck('actor_id')->unique()->all())->toBe([$this->workspace->owner_id])
        ->and($audits->pluck('subject_id')->unique()->all())->toBe([$this->workspace->id])
        ->and($audits[1]->meta)->toEqual(['files' => 18]);
});

it('writes the email in the owner language with the link and until when it works', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'ar'])->save();

    requestWorkspaceExport();

    Mail::assertSent(WorkspaceExportReadyMail::class, function (WorkspaceExportReadyMail $mail): bool {
        $mail->assertHasSubject('تصدير مساحة العمل جاهز')
            ->assertSeeInHtml('تنزيل التصدير')
            ->assertSeeInHtml('Studio Sara')
            ->assertSeeInHtml(e($mail->downloadUrl), false);

        return true;
    });
});

it('refuses a link that has expired or was tampered with', function (): void {
    $url = requestWorkspaceExport();

    $this->get($url.'x')->assertForbidden();

    $this->travel(73)->hours();

    $this->get($url)->assertForbidden();
});

it('answers 404 to the owner of another workspace holding the link, and for an export that is gone', function (): void {
    $url = requestWorkspaceExport();

    $this->actingAs(Workspace::factory()->create()->owner)->get($url)->assertNotFound();

    Storage::disk('local')->deleteDirectory('workspaces/'.$this->workspace->id.'/exports');

    $this->actingAs($this->workspace->owner)->get($url)->assertNotFound();
});

it('lets only the workspace owner take the workspace out', function (): void {
    $member = User::factory()->create(['current_workspace_id' => $this->workspace->id]);
    WorkspaceMember::factory()->create(['workspace_id' => $this->workspace->id, 'user_id' => $member->id]);

    $this->actingAs($member)->get(route('settings.data'))->assertOk()->assertDontSee(route('settings.data.export.store'));
    $this->actingAs($member)->post(route('settings.data.export.store'))->assertForbidden();

    Mail::assertNothingSent();
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('offers the workspace export to the owner on the data page', function (): void {
    $this->get(route('settings.data'))
        ->assertOk()
        ->assertSee(route('settings.data.export.store'))
        ->assertSeeText('Email me the export');
});

it('lets a workspace ask for three exports an hour', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->post(route('settings.data.export.store'))->assertRedirect(route('settings.data'));
    }

    $this->post(route('settings.data.export.store'))->assertTooManyRequests();
});

it('sends guests to sign in', function (): void {
    auth()->logout();

    $this->post(route('settings.data.export.store'))->assertRedirect(route('login'));
});

it('deletes the export zips whose links have expired', function (): void {
    $disk = Storage::disk('local');
    $old = 'workspaces/'.$this->workspace->id.'/exports/old.zip';
    $fresh = 'workspaces/'.$this->workspace->id.'/exports/fresh.zip';
    $disk->put($old, 'zip');
    $disk->put($fresh, 'zip');
    touch($disk->path($old), now()->subHours(73)->getTimestamp());

    $this->artisan('workspaces:prune-exports')->expectsOutputToContain('Deleted 1 expired workspace export(s).')->assertSuccessful();

    expect($disk->exists($old))->toBeFalse()
        ->and($disk->exists($fresh))->toBeTrue();
});
