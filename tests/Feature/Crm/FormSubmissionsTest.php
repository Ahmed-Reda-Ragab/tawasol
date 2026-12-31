<?php

declare(strict_types=1);

use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeFile;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Media\Models\Media;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Services\WorkspaceExports;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
 * The submissions of one form (S27): the leads filter, the CSV with a column per question,
 * and the visitors' files in an erasure and in the workspace export.
 */

beforeEach(function (): void {
    Storage::fake('local');
    config(['plans.plans.free.features' => [...config('plans.plans.free.features'), 'crm.export' => true]]);
    $this->workspace = Workspace::factory()->create(['default_locale' => 'en', 'timezone' => 'UTC']);
    $this->workspace->owner->forceFill(['locale' => 'en', 'timezone' => 'UTC'])->save();
    $this->section = (string) Str::ulid();
    $this->otherSection = (string) Str::ulid();
    $this->actingAs($this->workspace->owner);
});

/**
 * @param  array<string, string>  $questions  label => answer
 * @param  list<IntakeFile>  $files
 */
function sendToForm(string $section, string $name, array $questions = [], array $files = [], string $verdict = 'clean', ?Workspace $workspace = null): ?Lead
{
    $answers = [['key' => 'name', 'label' => 'Name', 'value' => $name, 'type' => 'short_text']];

    foreach ($questions as $label => $value) {
        $answers[] = ['key' => 'q_'.Str::slug($label), 'label' => $label, 'value' => $value, 'type' => $files === [] ? 'short_text' : 'file'];
    }

    $result = app(Intake::class)->record(new IntakeSubmission(
        workspaceId: ($workspace ?? test()->workspace)->id,
        websiteId: null,
        formType: 'contact',
        locale: 'en',
        pageId: null,
        sectionId: $section,
        serviceId: null,
        answers: $answers,
        name: $name,
        email: Str::slug($name).'@example.com',
        phone: null,
        message: null,
        spamVerdict: $verdict,
        spamReason: $verdict === 'spam' ? IntakeSubmission::REASON_TOO_FAST : null,
        files: $files,
    ));

    return $result->leadId === null ? null : Lead::withoutWorkspaceScope()->find($result->leadId);
}

function briefFile(string $name = 'brief.pdf'): IntakeFile
{
    return new IntakeFile('q_brief', $name, UploadedFile::fake()->createWithContent($name, '%PDF-1.4 hello'));
}

/**
 * @return list<list<string|null>>
 */
function formCsv(string $section): array
{
    $content = test()->get(route('exports.forms.show', $section))->assertOk()->streamedContent();
    $lines = array_filter(explode("\n", substr($content, 3)));

    return array_values(array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines));
}

it('filters the leads and the board by form, and offers its export', function (): void {
    sendToForm($this->section, 'Sara Ali');
    sendToForm($this->otherSection, 'Omar Adel');

    foreach (['leads.index', 'leads.board'] as $route) {
        $this->get(route($route, ['form' => $this->section]))
            ->assertOk()
            ->assertSeeText('Sara Ali')
            ->assertDontSeeText('Omar Adel')
            ->assertSee(route('exports.forms.show', $this->section));
    }

    $this->get(route('leads.index', ['form' => (string) Str::ulid()]))->assertOk()->assertSeeText('Sara Ali')->assertSeeText('Omar Adel');
});

it('exports one form with a column per question, safe for spreadsheets, and audits it', function (): void {
    sendToForm($this->section, 'Sara', ['Budget' => '=1+1', 'Old question' => 'yes']);
    $this->travel(1)->minutes();
    sendToForm($this->section, 'Omar', ['Budget' => '5000']);
    sendToForm($this->section, 'Spammer', ['Budget' => '1'], verdict: 'spam');
    sendToForm($this->otherSection, 'Mona', ['City' => 'Giza']);

    [$head, $first, $second] = $rows = formCsv($this->section);

    expect($rows)->toHaveCount(3)
        ->and(array_slice($head, 3))->toBe(['Name', 'Budget', 'Old question'])
        ->and(array_slice($first, 3))->toBe(['Omar', '5000', ''])
        ->and(array_slice($second, 3))->toBe(['Sara', "'=1+1", 'yes'])
        ->and(AdminAuditLog::query()->where('action', 'crm.form_exported')->sole()->meta)->toMatchArray(['rows' => 2]);
});

it('never exports the form of another workspace', function (): void {
    sendToForm($this->section, 'Sara', workspace: Workspace::factory()->create());

    $this->get(route('exports.forms.show', $this->section))->assertNotFound();
});

it('needs the export feature of the plan', function (): void {
    config(['plans.plans.free.features' => [...config('plans.plans.free.features'), 'crm.export' => false]]);
    sendToForm($this->section, 'Sara');

    $this->get(route('exports.forms.show', $this->section))->assertRedirect(route('settings.data'));
});

it('deletes the files of a contact who is erased, and nobody else\'s', function (): void {
    $lead = sendToForm($this->section, 'Sara', ['Brief' => 'brief.pdf'], [briefFile()]);
    sendToForm($this->section, 'Omar', ['Brief' => 'other.pdf'], [briefFile('other.pdf')]);
    $path = Media::withoutWorkspaceScope()->where('name', 'brief.pdf')->sole()->getPathRelativeToRoot();
    Storage::disk('local')->assertExists($path);

    $this->post(route('leads.contact-erasure.store', $lead), ['password' => 'password'])->assertRedirect(route('leads.show', $lead));

    Storage::disk('local')->assertMissing($path);
    expect(Media::withoutWorkspaceScope()->pluck('name')->all())->toBe(['other.pdf'])
        ->and(AdminAuditLog::query()->where('action', 'crm.contact_erased')->sole()->meta)->toMatchArray(['files' => 1]);
});

it('puts the files in the workspace export, listed with their submission', function (): void {
    sendToForm($this->section, 'Sara', ['Brief' => 'brief.pdf, brief.pdf'], [briefFile(), briefFile()]);
    sendToForm($this->section, 'Omar', ['Brief' => 'secret.pdf'], [briefFile('secret.pdf')], workspace: Workspace::factory()->create());

    $context = $this->workspace->toContext();
    $exports = app(WorkspaceExports::class);
    ['token' => $token] = app(CurrentWorkspace::class)->runAs($context, fn (): array => $exports->build($context));

    $zip = new ZipArchive;
    $zip->open($exports->disk()->path($exports->path($context->id, $token)));
    $listed = json_decode((string) $zip->getFromName('submissions.json'), true)[0]['files'];
    $names = array_filter(array_map(fn (int $index): string => (string) $zip->getNameIndex($index), range(0, $zip->numFiles - 1)), fn (string $name): bool => str_starts_with($name, 'submission-files/'));

    expect($listed)->toHaveCount(2)
        ->and(array_values($names))->toEqualCanonicalizing($listed)
        ->and($zip->getFromName($listed[0]))->toBe('%PDF-1.4 hello');

    $zip->close();
});
