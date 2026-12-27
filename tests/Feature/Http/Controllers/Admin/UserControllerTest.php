<?php

declare(strict_types=1);

use App\Models\User;

it('lists every account for staff, newest first', function (): void {
    User::factory()->create(['name' => 'Older Account', 'created_at' => now()->subDay()]);
    User::factory()->unverified()->create(['name' => 'Newer Account']);
    signInAsStaff();

    $this->get(route('admin.users.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Newer Account', 'Email not confirmed', 'Older Account', 'Email confirmed']);
});

it('finds accounts by name or email, in any letter case', function (string $term): void {
    User::factory()->create(['name' => 'Mona Elsayed', 'email' => 'mona@example.com']);
    User::factory()->create(['name' => 'Karim Adel', 'email' => 'karim@example.com']);
    signInAsStaff();

    $this->get(route('admin.users.index', ['q' => $term]))
        ->assertSeeText('Mona Elsayed')
        ->assertDontSeeText('Karim Adel');
})->with(['name' => ['elsayed'], 'email' => ['MONA@']]);

it('pages through long lists and keeps the search', function (): void {
    User::factory()->count(26)->create(['name' => 'Same Name']);
    signInAsStaff();

    $this->get(route('admin.users.index', ['q' => 'same']))
        ->assertSee(e(route('admin.users.index', ['q' => 'same', 'page' => 2])), false);
});

it('says so when nothing matches', function (): void {
    signInAsStaff();

    $this->get(route('admin.users.index', ['q' => 'nobody-like-this']))->assertSeeText('No results');
});
