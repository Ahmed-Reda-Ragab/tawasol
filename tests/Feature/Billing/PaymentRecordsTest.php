<?php

declare(strict_types=1);

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentRecord;
use App\Modules\Billing\Models\Plan;
use App\Modules\Workspace\Events\WorkspacePurging;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), function (): void {
        $plan = Plan::query()->where('key', 'pro')->sole();
        Payment::factory()->create(['plan_id' => $plan->id, 'amount' => 9950, 'currency' => 'EGP', 'period_months' => 1, 'gateway' => 'manual'])
            ->forceFill(['status' => 'paid', 'paid_at' => '2027-01-05 10:00:00', 'receipt_number' => 'TW-2027-000001', 'gateway_ref' => 'BANK-REF-9'])->save();
        Payment::factory()->create(['plan_id' => $plan->id]);
    });
});

it('keeps the paid payments of a purged workspace without personal data', function (): void {
    $this->workspace->forceFill(['deletion_requested_at' => now()->subDays(15), 'purge_after' => now()->subDay()])->save();

    $this->artisan('workspaces:purge')->assertSuccessful();

    $record = PaymentRecord::query()->sole();

    expect(Payment::withoutWorkspaceScope()->count())->toBe(0)
        ->and($record->only(['receipt_number', 'plan', 'amount', 'currency', 'period_months', 'gateway']))->toBe([
            'receipt_number' => 'TW-2027-000001', 'plan' => 'pro', 'amount' => 9950, 'currency' => 'EGP', 'period_months' => 1, 'gateway' => 'manual',
        ])
        ->and($record->paid_at->toDateTimeString())->toBe('2027-01-05 10:00:00')
        ->and(array_intersect(Schema::getColumnListing('payment_records'), ['workspace_id', 'subscription_id', 'reference', 'gateway_ref', 'confirmed_by']))->toBe([]);
});

it('keeps each receipt once when a purge is tried again', function (): void {
    WorkspacePurging::dispatch($this->workspace->id);
    WorkspacePurging::dispatch($this->workspace->id);

    expect(PaymentRecord::query()->count())->toBe(1);
});
