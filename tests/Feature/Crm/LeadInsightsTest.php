<?php

declare(strict_types=1);

use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
});

it('counts the leads that are still new and lists the newest of them', function (): void {
    $nour = Lead::factory()->for(Contact::factory()->state(['name' => 'Nour']))->create(['created_at' => now()->subHours(3)]);
    Lead::factory()->for(Contact::factory()->state(['name' => 'Hala']))->withStatus(LeadStatus::Contacted)->create();
    $omar = Lead::factory()->for(Contact::factory()->state(['name' => null, 'email' => 'omar@example.com']))->ofType(FormType::Callback)->create(['created_at' => now()->subHour()]);
    Lead::factory()->for(Contact::factory()->state(['name' => 'Old']))->create(['created_at' => now()->subDays(3)]);
    Lead::factory()->create()->delete();

    $insights = app(LeadInsights::class);
    $latest = $insights->latestNew(2);

    expect($insights->newCount())->toBe(3)
        ->and(array_map(static fn ($lead): string => $lead->id, $latest))->toBe([$omar->id, $nour->id])
        ->and($latest[0]->contactName)->toBe('omar@example.com')
        ->and($latest[0]->formType)->toBe('callback')
        ->and($latest[0]->websiteId)->toBe($omar->website_id)
        ->and($latest[1]->contactName)->toBe('Nour');
});

it('counts the leads of each day and each website in the workspace', function (): void {
    $site = Website::factory()->create();
    $other = Website::factory()->create();
    Lead::factory()->state(['website_id' => $site->id])->count(2)->create();
    Lead::factory()->state(['website_id' => $site->id])->create(['created_at' => now()->subDays(2)]);
    Lead::factory()->state(['website_id' => $other->id])->create(['created_at' => now()->subDay()]);
    Lead::factory()->state(['website_id' => $site->id])->create(['created_at' => now()->subDays(8)]);
    Lead::factory()->state(['website_id' => $site->id])->create()->delete();

    $elsewhere = Workspace::factory()->create();
    enterWorkspace($elsewhere);
    Lead::factory()->count(5)->create();
    enterWorkspace($this->workspace);

    $today = CarbonImmutable::today();
    $insights = app(LeadInsights::class);

    expect($insights->daily($today->subDays(2), $today))->toBe([
        $today->subDays(2)->toDateString() => 1,
        $today->subDay()->toDateString() => 1,
        $today->toDateString() => 2,
    ])->and($insights->daily($today->subDays(2), $today, $site->id))->toBe([
        $today->subDays(2)->toDateString() => 1,
        $today->subDay()->toDateString() => 0,
        $today->toDateString() => 2,
    ])->and($insights->byWebsite($today->subDays(6), $today))->toEqualCanonicalizing([
        $site->id => 3,
        $other->id => 1,
    ]);
});
