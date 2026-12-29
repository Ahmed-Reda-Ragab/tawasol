<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace(Workspace::factory()->create(['default_locale' => 'ar']));
    $this->profile = ProfessionalProfile::factory()->create(['name' => ['ar' => 'منى السيد', 'en' => 'Mona Elsayed']]);
    $this->owner = User::query()->findOrFail($this->workspace->owner_id);
});

/**
 * An upload of the given bytes, whose type is sniffed from its content the way a real
 * upload's is (a fake file reports the type of its name).
 */
function profileCvUpload(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, null, true);
}

/**
 * A small file that is a PDF by its content.
 */
function profileCvPdf(string $name = 'my cv.pdf', int $padding = 0): UploadedFile
{
    return profileCvUpload($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n".str_repeat('0', $padding)."\n%%EOF\n");
}

/**
 * The profile's CV media in the language, if any.
 */
function profileCvMedia(Locale $locale): ?Media
{
    return ProfessionalProfile::query()->sole()->cv($locale);
}

it('keeps a 5 MB limit by default', function (): void {
    expect(config('media.cv_max_kilobytes'))->toBe(5120);
});

it('uploads a CV in each language to the private disk, and websites hear about it', function (): void {
    $version = (int) $this->workspace->fresh()->content_version;

    $this->actingAs($this->owner)
        ->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf()])
        ->assertRedirect(route('profile.edit').'#cv')
        ->assertSessionHas('status');
    $this->put(route('profile.cv.update', 'en'), ['cv' => profileCvPdf('english.pdf')])->assertRedirect(route('profile.edit').'#cv');

    $arabic = profileCvMedia(Locale::Arabic);

    expect($arabic?->mime_type)->toBe('application/pdf')
        ->and($arabic?->disk)->toBe('local')
        ->and(profileCvMedia(Locale::English))->not->toBeNull()
        ->and((int) $this->workspace->fresh()->content_version)->toBeGreaterThan($version);
    Storage::disk('local')->assertExists($arabic->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing($arabic->getPathRelativeToRoot());
});

it('replaces the CV of a language with the new one', function (): void {
    $this->actingAs($this->owner)->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf()]);
    $first = profileCvMedia(Locale::Arabic);

    $this->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf('newer.pdf', 10)]);

    expect(ProfessionalProfile::query()->sole()->getMedia(ProfessionalProfile::cvCollection(Locale::Arabic)))->toHaveCount(1)
        ->and(profileCvMedia(Locale::Arabic)?->id)->not->toBe($first?->id);
    Storage::disk('local')->assertMissing($first->getPathRelativeToRoot());
});

it('takes only a PDF, told by its content', function (UploadedFile $file, string $message): void {
    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'en')
        ->from(route('profile.edit'))
        ->put(route('profile.cv.update', 'en'), ['cv' => $file])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrorsIn('cv_en', ['cv' => $message]);

    expect(profileCvMedia(Locale::English))->toBeNull();
})->with([
    'a text file named .pdf' => [fn (): UploadedFile => profileCvUpload('cv.pdf', 'Just some text, not a PDF.'), 'Choose a PDF file.'],
    'an HTML page named .pdf' => [fn (): UploadedFile => profileCvUpload('cv.pdf', '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'), 'Choose a PDF file.'],
    'a PDF named .txt' => [fn (): UploadedFile => profileCvPdf('cv.txt'), 'Choose a PDF file.'],
    'an image' => [fn (): UploadedFile => UploadedFile::fake()->image('cv.png'), 'Choose a PDF file.'],
]);

it('refuses a CV over the size limit', function (): void {
    config(['media.cv_max_kilobytes' => 2]);

    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'en')
        ->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf('big.pdf', 3000)])
        ->assertSessionHasErrorsIn('cv_ar', 'cv');

    expect(profileCvMedia(Locale::Arabic))->toBeNull();
});

it('refuses a CV when the plan\'s storage is full', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => 0]]);

    $this->actingAs($this->owner)
        ->withHeader('Accept-Language', 'en')
        ->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf()])
        ->assertSessionHasErrorsIn('cv_ar', ['cv' => 'Your plan\'s storage is full. Delete files you no longer use, or upgrade your plan.']);

    expect(profileCvMedia(Locale::Arabic))->toBeNull();
});

it('lets the owner download the CV as a PDF attachment with a safe name', function (): void {
    $this->actingAs($this->owner)->put(route('profile.cv.update', 'en'), ['cv' => profileCvPdf('../../etc/passwd.pdf')]);

    $response = $this->get(route('profile.cv.show', 'en'))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename=mona-elsayed-cv-en.pdf')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('private')
        ->and($response->streamedContent())->toStartWith('%PDF-1.4');

    $this->get(route('profile.cv.show', 'ar'))->assertNotFound();
});

it('removes the CV of a language', function (): void {
    $this->actingAs($this->owner)->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf()]);
    $path = profileCvMedia(Locale::Arabic)?->getPathRelativeToRoot();

    $this->delete(route('profile.cv.destroy', 'ar'))->assertRedirect(route('profile.edit').'#cv');

    expect(profileCvMedia(Locale::Arabic))->toBeNull();
    Storage::disk('local')->assertMissing((string) $path);

    $this->delete(route('profile.cv.destroy', 'ar'))->assertNotFound();
});

it('shows each language\'s CV on the profile page', function (): void {
    $this->actingAs($this->owner)->put(route('profile.cv.update', 'ar'), ['cv' => profileCvPdf()]);

    $this->withHeader('Accept-Language', 'en')
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('href="'.route('profile.cv.show', 'ar').'"', false)
        ->assertSee('action="'.route('profile.cv.destroy', 'ar').'"', false)
        ->assertSee('action="'.route('profile.cv.update', 'en').'"', false)
        ->assertDontSee('href="'.route('profile.cv.show', 'en').'"', false)
        ->assertSeeText('No CV in this language yet.');
});

it('has no CV routes for a language the product does not support', function (): void {
    $this->actingAs($this->owner)->get('/profile/cv/fr')->assertNotFound();
});

it('keeps each workspace\'s CV to itself', function (): void {
    workspaceIsolation(function (): Media {
        $profile = ProfessionalProfile::factory()->create();

        return $profile->addMedia(profileCvPdf())->toMediaCollection(ProfessionalProfile::cvCollection(Locale::Arabic));
    })
        ->view(fn (): string => route('profile.cv.show', 'ar'))
        ->delete(fn (): string => route('profile.cv.destroy', 'ar'))
        ->assert();
});
