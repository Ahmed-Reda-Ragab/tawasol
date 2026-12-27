<?php

declare(strict_types=1);

use App\Modules\Workspace\Models\Workspace;

it('greets the owner inside their workspace in their language', function (string $locale, string $greeting, string $emptyState): void {
    $workspace = Workspace::factory()->create(['name' => 'Studio Mona']);
    $owner = $workspace->owner;
    $owner->forceFill(['name' => 'Mona', 'locale' => $locale])->save();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText($greeting)
        ->assertSeeText('Studio Mona')
        ->assertSeeText($emptyState)
        ->assertSee('aria-current="page"', false);
})->with([
    'Arabic' => ['ar', 'أهلًا، Mona', 'لا يوجد نشاط بعد'],
    'English' => ['en', 'Welcome, Mona', 'No activity yet'],
]);

it('keeps guests out of the dashboard', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('sends signed-in users from the home page to their dashboard', function (): void {
    $this->actingAs(Workspace::factory()->create()->owner)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});
