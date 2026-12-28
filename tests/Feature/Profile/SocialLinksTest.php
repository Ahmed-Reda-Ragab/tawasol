<?php

declare(strict_types=1);

use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<int, array<string, string>>  $links
 */
function submitLinks(array $links): TestResponse
{
    return test()->put(route('profile.update'), [
        'name' => ['ar' => 'سارة منصور'],
        'social_links' => $links,
    ]);
}

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create();
    $this->actingAs($this->workspace->owner);
});

it('saves links in the order given and ignores rows left empty', function (): void {
    submitLinks([
        ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/sara'],
        ['platform' => '', 'url' => ''],
        ['platform' => 'website', 'url' => 'https://sara.design'],
    ])->assertSessionHasNoErrors();

    expect(ProfessionalProfile::withoutWorkspaceScope()->firstWhere('workspace_id', $this->workspace->id)?->social_links)->toEqual([
        ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/sara'],
        ['platform' => 'website', 'url' => 'https://sara.design'],
    ]);
});

it('rejects links that are unsafe, mistyped or on the wrong platform', function (array $link, string $failing): void {
    submitLinks([$link])->assertSessionHasErrors($failing);
})->with([
    'unknown platform' => [['platform' => 'myspace', 'url' => 'https://myspace.com/sara'], 'social_links.0.platform'],
    'platform missing' => [['platform' => '', 'url' => 'https://behance.net/sara'], 'social_links.0.platform'],
    'link missing' => [['platform' => 'github', 'url' => ''], 'social_links.0.url'],
    'plain http' => [['platform' => 'website', 'url' => 'http://sara.design'], 'social_links.0.url'],
    'javascript link' => [['platform' => 'website', 'url' => 'javascript:alert(1)'], 'social_links.0.url'],
    'another platform\'s domain' => [['platform' => 'linkedin', 'url' => 'https://facebook.com/sara'], 'social_links.0.url'],
    'a look-alike domain' => [['platform' => 'instagram', 'url' => 'https://instagram.com.evil.example/sara'], 'social_links.0.url'],
]);

it('says which platform the link should be on', function (): void {
    submitLinks([['platform' => 'linkedin', 'url' => 'https://facebook.com/sara']])
        ->assertSessionHasErrors(['social_links.0.url' => 'This link is not on LinkedIn.']);
});

it('allows at most ten links', function (): void {
    $links = array_fill(0, 11, ['platform' => 'website', 'url' => 'https://sara.design']);

    submitLinks($links)->assertSessionHasErrors('social_links');
});

it('shows saved links in the editor', function (): void {
    submitLinks([['platform' => 'github', 'url' => 'https://github.com/sara']]);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('github.com', false)
        ->assertSee(__('profile.social.add'));
});
