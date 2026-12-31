<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Enums\FilesIssue;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Media\Contracts\StorageUsage;
use App\Modules\Media\Models\Media;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Media\UploadName;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
 * Questions that take files (S27): on the published form, at its endpoint, in the lead,
 * against the plan and its storage.
 */

beforeEach(function (): void {
    Storage::fake('local');
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
    planWithFiles(true);
    $this->workspace = Workspace::factory()->create(['default_locale' => 'en']);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();

    inFilesWorkspace(function (): void {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        $this->website = app(CreateWebsite::class)->handle('Studio', app(PresetRegistry::class)->find('freelancer'), [Locale::English]);
        $this->website->update(['slug' => 'studio']);
        $this->section = app(AddSection::class)->handle($this->website, app(SectionRegistry::class)->find('callback'), 'card');
    });
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inFilesWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

function planWithFiles(bool $allowed, int $storageMb = 200): void
{
    config([
        'plans.plans.free.features' => [...config('plans.plans.free.features'), 'forms.files' => $allowed],
        'plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => $storageMb],
    ]);
}

/**
 * @param  array<string, string>  $changes
 */
function saveFileQuestion(array $changes = []): TestResponse
{
    $content = inFilesWorkspace(fn (): array => PageSection::query()->findOrFail(test()->section->id)->contentFor('en'));

    return test()->actingAs(test()->workspace->owner)->putJson(route('websites.sections.update', [test()->website, test()->section]), [
        'content' => ['en' => [...$content, 'questions' => [
            ['id' => 'refs', 'label' => 'Reference images', 'type' => 'file', 'options' => '', 'required' => '0', 'show_when' => '', ...$changes],
        ]]],
    ]);
}

function publishFileSite(): void
{
    inFilesWorkspace(fn () => app(PublishWebsite::class)->handle(Website::query()->findOrFail(test()->website->id), test()->workspace->owner));
}

/**
 * @param  array<string, mixed>  $answers
 */
function sendFileForm(array $answers, int $age = 10): TestResponse
{
    return test()->withHeader('Accept', 'application/json')->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => test()->section->id,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue(test()->website->id, test()->section->id, now()->getTimestamp() - $age),
        FormSchema::HONEYPOT_INPUT => '',
        'name' => 'Sara',
        'phone' => '01012345678',
        ...$answers,
    ], ['Content-Type' => 'multipart/form-data']);
}

/**
 * A file whose type is read from its content, as from a browser (the fakes read it from the name).
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function pdfUpload(string $name = 'brief.pdf', int $kilobytes = 1): UploadedFile
{
    return realUpload($name, '%PDF-1.4'.str_repeat("\n%", $kilobytes * 512));
}

it('keeps the files with the lead, privately and counted in the storage', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();

    sendFileForm(['q_refs' => [UploadedFile::fake()->image('شعار قديم.png', 40, 40), pdfUpload()]])->assertOk();

    $submission = FormSubmission::withoutWorkspaceScope()->sole();
    $media = Media::withoutWorkspaceScope()->get();

    expect($submission->files_issue)->toBeNull()
        ->and(collect($submission->answers)->firstWhere('key', 'q_refs'))->toMatchArray(['type' => 'file', 'value' => 'شعار قديم.png, brief.pdf'])
        ->and($media->pluck('name')->all())->toBe(['شعار قديم.png', 'brief.pdf'])
        ->and($media->pluck('disk')->unique()->all())->toBe(['local'])
        ->and($media->pluck('workspace_id')->unique()->all())->toBe([$this->workspace->id])
        ->and(inFilesWorkspace(fn (): int => app(StorageUsage::class)->bytesUsed()))->toBe((int) $media->sum('size'));

    $lead = Lead::withoutWorkspaceScope()->sole();
    $this->withHeader('Accept', 'text/html')->actingAs($this->workspace->owner)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(route('leads.files.show', [$lead, $media[1]->uuid]))
        ->assertDontSee('data-lead="files-issue"', false);

    $download = $this->get(route('leads.files.show', [$lead, $media[1]->uuid]))->assertOk();

    expect($download->headers->get('Content-Disposition'))->toStartWith('attachment')->toContain('brief.pdf')
        ->and($download->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($download->headers->get('Cache-Control'))->toContain('no-store')
        ->and($download->streamedContent())->toStartWith('%PDF-1.4');
});

it('gives a file only through its own lead and workspace', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();
    sendFileForm(['q_refs' => [pdfUpload()]])->assertOk();
    $lead = Lead::withoutWorkspaceScope()->sole();
    $uuid = Media::withoutWorkspaceScope()->sole()->uuid;
    $otherLead = inFilesWorkspace(fn (): Lead => Lead::factory()->create());
    $this->withHeader('Accept', 'text/html');

    $this->actingAs($this->workspace->owner)->get(route('leads.files.show', [$otherLead, $uuid]))->assertNotFound();
    $this->actingAs(Workspace::factory()->create()->owner)->get(route('leads.files.show', [$lead, $uuid]))->assertNotFound();
    auth()->logout();
    $this->get(route('leads.files.show', [$lead, $uuid]))->assertRedirect(route('login'));
});

it('refuses other types, big files and too many of them', function (Closure $files, string $message): void {
    saveFileQuestion()->assertOk();
    publishFileSite();

    sendFileForm(['q_refs' => $files()])
        ->assertUnprocessable()
        ->assertJsonPath('errors.q_refs.0', __($message, FormSchema::fileLimits(), 'en'));

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse()
        ->and(Media::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'an SVG' => [fn (): array => [realUpload('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>')], 'forms.files.type'],
    'a page named as a photo' => [fn (): array => [realUpload('photo.jpg', '<html><script>alert(1)</script></html>')], 'forms.files.type'],
    'a photo named as a script' => [fn (): array => [new UploadedFile(UploadedFile::fake()->image('a.png')->getPathname(), 'shell.php', 'image/png', null, true)], 'forms.files.type'],
    'over the size' => [fn (): array => [pdfUpload('big.pdf', 5200)], 'forms.files.size'],
    'over the count' => [fn (): array => array_map(fn (int $number): UploadedFile => pdfUpload("{$number}.pdf"), range(1, 6)), 'forms.files.count'],
]);

it('asks for the file of a required question, whatever else is sent under its name', function (mixed $value): void {
    saveFileQuestion(['required' => '1'])->assertOk();
    publishFileSite();

    sendFileForm($value === null ? [] : ['q_refs' => $value])->assertUnprocessable()->assertJsonValidationErrors(['q_refs']);
})->with(['nothing' => null, 'text' => 'brief.pdf', 'a list of text' => [['brief.pdf']]]);

it('never loses the request when the storage is full, and tells the owner', function (): void {
    planWithFiles(true, storageMb: 0);
    saveFileQuestion()->assertOk();
    publishFileSite();

    sendFileForm(['q_refs' => [pdfUpload()]])->assertOk();

    $lead = Lead::withoutWorkspaceScope()->sole();
    expect(FormSubmission::withoutWorkspaceScope()->sole()->files_issue)->toBe(FilesIssue::StorageFull)
        ->and(Media::withoutWorkspaceScope()->exists())->toBeFalse();

    $this->withHeader('Accept', 'text/html')->actingAs($this->workspace->owner)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeText('brief.pdf')
        ->assertSeeText(__('crm.files.issues.storage_full', [], 'en'));
});

it('keeps the request when a file cannot be stored', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();
    Media::creating(fn () => throw new RuntimeException('disk'));

    sendFileForm(['q_refs' => [pdfUpload()]])->assertOk();

    expect(Lead::withoutWorkspaceScope()->count())->toBe(1)
        ->and(FormSubmission::withoutWorkspaceScope()->sole()->files_issue)->toBe(FilesIssue::Failed);
});

it('keeps no files of spam, and says so once it is released', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();

    sendFileForm(['q_refs' => [pdfUpload()]], age: 0)->assertOk();

    $submission = FormSubmission::withoutWorkspaceScope()->sole();
    expect($submission->spam_verdict)->toBe(SpamVerdict::Spam)
        ->and($submission->files_issue)->toBe(FilesIssue::Spam)
        ->and(Media::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('drops files sent to a form or a question that does not take them', function (): void {
    saveFileQuestion(['type' => 'short_text'])->assertOk();
    publishFileSite();

    sendFileForm(['extra' => pdfUpload()])->assertOk();

    expect(Media::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('refuses a request bigger than all the files may be, or with too much text', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();

    sendFileForm(['name' => str_repeat('a', 40000), 'q_refs' => [pdfUpload()]])->assertStatus(413);

    config(['sites.forms.max_upload_bytes' => 4096]);
    sendFileForm(['q_refs' => [pdfUpload('a.pdf', 10)]])->assertStatus(413);
});

it('draws the file input with its limits, and only then sends the form as multipart', function (): void {
    publishFileSite();
    expect((string) $this->get(route('sites.page', ['site' => 'studio']))->getContent())->not->toContain('multipart/form-data');

    saveFileQuestion(['required' => '1'])->assertOk();
    publishFileSite();
    $html = (string) $this->withHeader('Accept', 'text/html')->get(route('sites.page', ['site' => 'studio']))->assertOk()->getContent();

    expect($html)->toContain('enctype="multipart/form-data"')
        ->toMatch('/type="file"[^>]*name="q_refs\[\]"[^>]*accept="\.jpg,\.jpeg,\.png,\.webp,\.pdf"/s')
        ->toContain(e(__('forms.files.hint', FormSchema::fileLimits(), 'en')));
});

it('comes back with the error for a visitor without JavaScript', function (): void {
    saveFileQuestion()->assertOk();
    publishFileSite();

    $response = $this->withHeader('Accept', 'text/html')->post(route('sites.forms.store', ['site' => 'studio']), [
        FormSchema::SECTION_INPUT => $this->section->id,
        FormSchema::LOCALE_INPUT => 'en',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($this->website->id, $this->section->id, now()->getTimestamp() - 10),
        'name' => 'Sara',
        'phone' => '01012345678',
        'q_refs' => [realUpload('notes.txt', 'hello')],
    ])->assertStatus(303);

    $this->get((string) $response->headers->get('Location'))
        ->assertOk()
        ->assertSee('value="Sara"', false)
        ->assertSeeText(__('forms.files.type', [], 'en'));
});

it('refuses a new file question without the plan feature, and keeps an old one working', function (): void {
    planWithFiles(false);
    saveFileQuestion()
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.en.questions' => __('editor.questions.files_locked', [], 'en')]);

    planWithFiles(true);
    saveFileQuestion()->assertOk();
    planWithFiles(false);

    saveFileQuestion(['label' => 'Your images'])->assertOk();
    publishFileSite();
    sendFileForm(['q_refs' => [pdfUpload()]])->assertOk();

    expect(Media::withoutWorkspaceScope()->count())->toBe(1);
});

it('gives file questions to the paid plans only', function (): void {
    planWithFiles(false);

    expect(array_map(fn (array $plan): bool => $plan['features']['forms.files'], config('plans.plans')))
        ->toBe(['free' => false, 'pro' => true, 'business' => true]);
});

it('cleans the names of files', function (string $name, string $clean): void {
    expect(UploadName::clean($name))->toBe($clean);
})->with([
    'a path' => ['../../etc/passwd.pdf', 'etc-passwd.pdf'],
    'a Windows path' => ['C:\\temp\\a.pdf', 'C-temp-a.pdf'],
    'a reversed extension' => ["invoice\u{202E}fdp.png", 'invoicefdp.png'],
    'nothing left' => ['../', 'file'],
    'Arabic' => ['صورة الشعار.png', 'صورة الشعار.png'],
    'too long' => [str_repeat('a', 300).'.pdf', str_repeat('a', 116).'.pdf'],
]);
