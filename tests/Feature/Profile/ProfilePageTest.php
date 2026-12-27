<?php

declare(strict_types=1);

use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
});

function profileOf(Workspace $workspace): ?ProfessionalProfile
{
    return ProfessionalProfile::withoutWorkspaceScope()->firstWhere('workspace_id', $workspace->id);
}

function ownerOf(string $language = 'ar'): Workspace
{
    $workspace = Workspace::factory()->create(['default_locale' => $language]);
    test()->actingAs($workspace->owner);

    return $workspace;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function profileForm(array $overrides = []): array
{
    return [
        'name' => ['ar' => 'سارة منصور', 'en' => 'Sara Mansour'],
        'headline' => ['ar' => 'مصممة هويات بصرية', 'en' => null],
        'location' => ['ar' => 'القاهرة', 'en' => ''],
        'bio' => ['ar' => 'أساعد الشركات الناشئة.', 'en' => null],
        'public_email' => 'hello@example.com',
        'public_phone' => '+20 100 123 4567',
        ...$overrides,
    ];
}

it('sends guests to the sign-in page', function (): void {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

it('opens with the workspace\'s main language first and the owner\'s name filled in', function (string $language, string $first): void {
    $workspace = ownerOf($language);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeInOrder([$first, $first === 'العربية' ? 'English' : 'العربية'])
        ->assertSee($workspace->owner->name);
})->with([
    'Arabic workspace' => ['ar', 'العربية'],
    'English workspace' => ['en', 'English'],
]);

it('saves the profile without storing blank languages', function (): void {
    $workspace = ownerOf();

    $this->put(route('profile.update'), profileForm())
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status');

    $profile = profileOf($workspace);
    expect($profile?->getTranslations('name'))->toBe(['ar' => 'سارة منصور', 'en' => 'Sara Mansour'])
        ->and($profile?->getTranslations('headline'))->toBe(['ar' => 'مصممة هويات بصرية'])
        ->and($profile?->getTranslations('location'))->toBe(['ar' => 'القاهرة'])
        ->and($profile?->public_email)->toBe('hello@example.com')
        ->and($profile?->public_phone)->toBe('+20 100 123 4567');
});

it('requires the name in the workspace\'s main language only', function (string $language, array $name, ?string $failing): void {
    ownerOf($language);

    $response = $this->put(route('profile.update'), profileForm(['name' => $name]));

    $failing === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($failing);
})->with([
    'Arabic workspace, Arabic only' => ['ar', ['ar' => 'سارة'], null],
    'Arabic workspace, English only' => ['ar', ['en' => 'Sara'], 'name.ar'],
    'English workspace, English only' => ['en', ['en' => 'Sara'], null],
    'English workspace, Arabic only' => ['en', ['ar' => 'سارة'], 'name.en'],
]);

it('rejects invalid contact details and photos', function (array $overrides, string $failing): void {
    ownerOf();

    $this->put(route('profile.update'), profileForm($overrides))->assertSessionHasErrors($failing);
})->with([
    'email' => [['public_email' => 'not-an-email'], 'public_email'],
    'phone with letters' => [['public_phone' => '0100-CALL-ME'], 'public_phone'],
    'photo too small' => [fn () => ['photo' => UploadedFile::fake()->image('tiny.jpg', 120, 120)], 'photo'],
    'photo not an image' => [fn () => ['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')], 'photo'],
    'photo as SVG' => [fn () => ['photo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], 'photo'],
    'photo over 5 MB' => [fn () => ['photo' => UploadedFile::fake()->image('big.jpg', 800, 800)->size(6000)], 'photo'],
]);

it('names the language in validation messages', function (): void {
    ownerOf();
    app()->setLocale('ar');

    $this->withHeader('Accept-Language', 'ar')
        ->put(route('profile.update'), profileForm(['name' => ['en' => 'Sara']]))
        ->assertSessionHasErrors(['name.ar' => 'حقل الاسم (العربية) مطلوب.']);
});

it('uploads a photo and removes it again', function (): void {
    $workspace = ownerOf();

    $this->put(route('profile.update'), profileForm(['photo' => UploadedFile::fake()->image('me.jpg', 400, 400)]))
        ->assertSessionHasNoErrors();

    $avatarOf = fn (): ?string => app(CurrentWorkspace::class)->runAs(
        $workspace->toContext(),
        fn (): ?string => profileOf($workspace)?->avatarUrl('thumb'),
    );

    expect($avatarOf())->toEndWith('file-thumb.webp');
    $this->get(route('profile.edit'))->assertSee((string) $avatarOf());

    $this->delete(route('profile.photo.destroy'))->assertRedirect(route('profile.edit'));

    expect($avatarOf())->toBeNull();
});

it('only ever edits the signed-in owner\'s own profile', function (): void {
    $other = Workspace::factory()->create();
    $this->actingAs($other->owner)->put(route('profile.update'), profileForm(['name' => ['ar' => 'غيري']]));

    $mine = ownerOf();
    $this->put(route('profile.update'), profileForm());

    expect(profileOf($other)?->name)->toBe('غيري')
        ->and(profileOf($mine)?->getTranslation('name', 'ar'))->toBe('سارة منصور');
});
