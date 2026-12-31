<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Directory\Services\QuoteRequests;
use App\Modules\Sites\Models\Website;
use Database\Seeders\Demo\DemoAccounts;
use Database\Seeders\Demo\Personas\Professionals;
use Database\Seeders\DemoProfessionalsSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    $seeder = new DemoProfessionalsSeeder;
    $seeder->imageSize = 0.05;
    app()->instance(DemoProfessionalsSeeder::class, $seeder);
});

it('adds the missing professionals to an existing demo, with its password, so quotes can be requested', function (): void {
    User::factory()->create(['email' => DemoAccounts::STAFF_EMAIL]);
    User::factory()->create(['email' => 'sara@tawasol.test', 'password' => 'the-demo-password']);

    $this->seed(DemoProfessionalsSeeder::class);
    $this->seed(DemoProfessionalsSeeder::class);

    $emails = array_column(array_column(Professionals::personas(), 'user'), 'email');
    expect(User::query()->count())->toBe(count($emails) + 2)
        ->and(Website::withoutWorkspaceScope()->whereNotNull('published_version_id')->count())->toBe(count($emails))
        ->and(app(QuoteRequests::class)->categories())->toHaveKey('design');

    foreach ($emails as $email) {
        expect(Auth::validate(['email' => $email, 'password' => 'the-demo-password']))->toBeTrue();
    }
});

it('adds nothing without the demo accounts', function (): void {
    $this->seed(DemoProfessionalsSeeder::class);

    expect(User::query()->count())->toBe(0);
});
