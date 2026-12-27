<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;

it('lists workspaces with their owner and member count', function (): void {
    $workspace = Workspace::factory()
        ->for(User::factory()->state(['name' => 'Mona Elsayed', 'email' => 'mona@example.com']), 'owner')
        ->create(['name' => 'Studio Mona', 'default_locale' => 'en']);
    WorkspaceMember::factory()->for($workspace)->create();
    signInAsStaff();

    $this->get(route('admin.workspaces.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Studio Mona', 'Mona Elsayed', 'mona@example.com', '2', 'English']);
});

it('finds workspaces by name or by owner email', function (string $term): void {
    Workspace::factory()->for(User::factory()->state(['email' => 'mona@example.com']), 'owner')->create(['name' => 'Studio Mona']);
    Workspace::factory()->create(['name' => 'Karim Law Office']);
    signInAsStaff();

    $this->get(route('admin.workspaces.index', ['q' => $term]))
        ->assertSeeText('Studio Mona')
        ->assertDontSeeText('Karim Law Office');
})->with(['workspace name' => ['studio'], 'owner email' => ['mona@']]);

it('leaves deleted workspaces out', function (): void {
    Workspace::factory()->create(['name' => 'Closed Studio'])->delete();
    signInAsStaff();

    $this->get(route('admin.workspaces.index'))->assertDontSeeText('Closed Studio');
});

it('keeps owners out of the admin lists', function (string $routeName): void {
    $this->actingAs(Workspace::factory()->create()->owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route($routeName))
        ->assertNotFound();
})->with(['admin.users.index', 'admin.workspaces.index']);
