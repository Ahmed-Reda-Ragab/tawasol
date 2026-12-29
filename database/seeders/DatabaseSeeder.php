<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(BillingPlansSeeder::class);

        // A local owner with a workspace, so the dashboard opens (password: "password", from UserFactory).
        $owner = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'locale' => 'ar',
        ]);

        Workspace::factory()->for($owner, 'owner')->create(['name' => 'Test Studio']);
    }
}
