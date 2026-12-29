<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\GatewayEventType;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\PaymentReceived;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Gateways\FakeGateway;
use App\Modules\Billing\Mail\PaymentReceivedMail;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\WebhookEvent;
use App\Modules\Billing\Services\PaymentSettlement;
use App\Modules\Billing\Services\Receipts;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
    Carbon::setTestNow('2027-03-01 10:00:00');
});

/**
 * Posts a fake gateway event the way its servers would, signed unless a signature is given.
 *
 * @param  array<string, mixed>  $fields
 * @return TestResponse<Response>
 */
function postFakeGatewayEvent(GatewayEventType $type, array $fields, ?string $id = null, ?string $signature = null): TestResponse
{
    $event = app(FakeGateway::class)->event($type, $fields, $id);

    return test()->call('POST', route('billing.webhooks.store', 'fake'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_FAKE_SIGNATURE' => $signature ?? $event['signature'],
    ], $event['body']);
}

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $make
 * @return TResult
 */
function insidePaymentsWorkspace(Workspace $workspace, Closure $make): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $make);
}

it('checks out a plan with the manual gateway: a pending payment with a reference code to quote', function (): void {
    $workspace = Workspace::factory()->create();

    $response = $this->actingAs($workspace->owner)
        ->post(route('billing.checkout.store'), ['plan' => 'pro', 'currency' => 'EGP', 'period' => 3]);

    $payment = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::query()->sole());
    $response->assertRedirect(route('billing.payments.show', $payment));

    expect($payment)
        ->status->toBe(PaymentStatus::Pending)
        ->amount->toBe(54900)
        ->currency->toBe('EGP')
        ->period_months->toBe(3)
        ->gateway->toBe('manual')
        ->billing_mode->toBe(BillingMode::Prepaid)
        ->and($payment->reference)->toMatch('/^TW-[A-HJ-NP-Z2-9]{8}$/');

    $this->post(route('billing.checkout.store'), ['plan' => 'pro', 'currency' => 'EGP', 'period' => 3])
        ->assertRedirect(route('billing.payments.show', $payment));

    expect(insidePaymentsWorkspace($workspace, fn (): int => Payment::query()->count()))->toBe(1);
});

it('refuses to sell a plan without a price, or in a currency or period not offered', function (array $input, ?string $error): void {
    $workspace = Workspace::factory()->create();

    $response = $this->actingAs($workspace->owner)->from(route('billing.plans.index'))->post(route('billing.checkout.store'), $input);

    if ($error === null) {
        $response->assertRedirect()->assertSessionHas('error', __('billing.refused.not_for_sale'));
    } else {
        $response->assertSessionHasErrors($error);
    }

    expect(Payment::withoutWorkspaceScope()->count())->toBe(0);
})->with([
    'free plan' => [['plan' => 'free', 'currency' => 'EGP', 'period' => 1], null],
    'unknown plan' => [['plan' => 'gold', 'currency' => 'EGP', 'period' => 1], 'plan'],
    'currency' => [['plan' => 'pro', 'currency' => 'EUR', 'period' => 1], 'currency'],
    'period' => [['plan' => 'pro', 'currency' => 'EGP', 'period' => 6], 'period'],
]);

it('numbers receipts in sequence within each year', function (): void {
    $receipts = app(Receipts::class);

    expect($receipts->next(Carbon::parse('2027-01-05 09:00')))->toBe('TW-2027-000001')
        ->and($receipts->next(Carbon::parse('2027-12-31 09:00')))->toBe('TW-2027-000002')
        ->and($receipts->next(Carbon::parse('2028-01-01 09:00')))->toBe('TW-2028-000001')
        ->and($receipts->next(Carbon::parse('2027-06-01 09:00')))->toBe('TW-2027-000003');
});

it('settles a paid payment once: receipt, subscription, audit row, event and the receipt email', function (): void {
    Event::fake([PaymentReceived::class]);
    $workspace = enterWorkspace();
    $payment = Payment::factory()->create(['period_months' => 3, 'amount' => 54900]);

    app(PaymentSettlement::class)->markPaid($payment, staffId: null, reason: null);

    $subscription = Subscription::query()->current()->sole();

    expect($payment->refresh())
        ->status->toBe(PaymentStatus::Paid)
        ->receipt_number->toBe('TW-2027-000001')
        ->subscription_id->toBe($subscription->id)
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->current_period_end?->toDateTimeString())->toBe('2027-06-01 10:00:00')
        ->and(AdminAuditLog::query()->where('action', 'payment.paid')->sole()->meta)->toMatchArray(['payment_id' => $payment->id, 'receipt' => 'TW-2027-000001']);
    Event::assertDispatched(PaymentReceived::class, fn (PaymentReceived $event): bool => $event->receiptNumber === 'TW-2027-000001' && $event->amount === 54900);
    Mail::assertQueued(PaymentReceivedMail::class, fn (PaymentReceivedMail $mail): bool => $mail->receiptNumber === 'TW-2027-000001' && $mail->hasTo($workspace->owner->email));

    expect(fn () => app(PaymentSettlement::class)->markPaid($payment))->toThrow(BillingActionRefused::class);
    Mail::assertQueuedCount(1);
});

it('links the receipt in the payment email, in the owner\'s language', function (): void {
    $workspace = enterWorkspace();
    $workspace->owner->forceFill(['locale' => 'ar'])->save();
    $payment = Payment::factory()->create();

    app(PaymentSettlement::class)->markPaid($payment);

    Mail::assertQueued(PaymentReceivedMail::class, function (PaymentReceivedMail $mail) use ($payment): bool {
        $mail->locale('ar');

        return str_contains($mail->render(), route('billing.payments.receipt', $payment))
            && str_contains($mail->render(), __('billing.mail.payment_received.action', [], 'ar'));
    });
});

it('pays with the fake gateway: its page, then a signed webhook that starts a recurring subscription', function (): void {
    config(['billing.gateway' => 'fake']);
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->post(route('billing.checkout.store'), ['plan' => 'business', 'currency' => 'USD', 'period' => 1])
        ->assertRedirect();

    $payment = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::query()->sole());

    $this->get(route('billing.fake-checkout.show', $payment))
        ->assertOk()
        ->assertSeeText(__('billing.fake.fail'))
        ->assertSee('billing\/webhooks\/fake', false)
        ->assertSee(FakeGateway::SIGNATURE_HEADER, false);

    postFakeGatewayEvent(GatewayEventType::PaymentSucceeded, ['reference' => $payment->reference, 'subscription' => 'fake_sub_1', 'charge' => 'fake_ch_1'], 'evt_1')
        ->assertOk()
        ->assertJson(['received' => true, 'processed' => true]);

    $subscription = insidePaymentsWorkspace($workspace, fn (): Subscription => Subscription::query()->current()->sole());

    expect($payment->refresh())
        ->status->toBe(PaymentStatus::Paid)
        ->gateway_ref->toBe('fake_ch_1')
        ->and($subscription)
        ->billing_mode->toBe(BillingMode::Recurring)
        ->gateway->toBe('fake')
        ->gateway_subscription_ref->toBe('fake_sub_1')
        ->status->toBe(SubscriptionStatus::Active);
});

it('applies a repeated webhook event once and answers 200 both times', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::factory()->create(['gateway' => 'fake', 'billing_mode' => BillingMode::Recurring]));

    postFakeGatewayEvent(GatewayEventType::PaymentSucceeded, ['reference' => $payment->reference, 'subscription' => 'fake_sub_9'], 'evt_twice')
        ->assertOk()->assertJson(['processed' => true]);
    postFakeGatewayEvent(GatewayEventType::PaymentSucceeded, ['reference' => $payment->reference, 'subscription' => 'fake_sub_9'], 'evt_twice')
        ->assertOk()->assertJson(['processed' => false]);

    expect(WebhookEvent::query()->count())->toBe(1)
        ->and(insidePaymentsWorkspace($workspace, fn (): int => Subscription::query()->count()))->toBe(1)
        ->and($payment->refresh()->receipt_number)->toBe('TW-2027-000001');
    Mail::assertQueuedCount(1);
});

it('marks a payment failed when the gateway says so, and offers to try again', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::factory()->create(['gateway' => 'fake']));

    postFakeGatewayEvent(GatewayEventType::PaymentFailed, ['reference' => $payment->reference])->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and(insidePaymentsWorkspace($workspace, fn (): int => Subscription::query()->count()))->toBe(0);

    $this->actingAs($workspace->owner)
        ->get(route('billing.payments.show', $payment))
        ->assertOk()
        ->assertSeeText(__('billing.checkout.failed'));
});

it('renews, puts past due and ends a recurring subscription from the gateway\'s events', function (): void {
    $workspace = Workspace::factory()->create();
    $subscription = insidePaymentsWorkspace($workspace, fn (): Subscription => Subscription::factory()->recurring()->create([
        'gateway_subscription_ref' => 'fake_sub_r',
        'current_period_end' => now()->addDay(),
    ]));

    postFakeGatewayEvent(GatewayEventType::RenewalFailed, ['subscription' => 'fake_sub_r'])->assertOk();
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);

    postFakeGatewayEvent(GatewayEventType::SubscriptionRenewed, ['subscription' => 'fake_sub_r', 'charge' => 'fake_ch_r', 'amount' => 900, 'currency' => 'USD'])->assertOk();
    expect($subscription->refresh())
        ->status->toBe(SubscriptionStatus::Active)
        ->current_period_end->toDateTimeString()->toBe('2027-04-01 10:00:00');

    $renewal = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::query()->sole());
    expect($renewal)->status->toBe(PaymentStatus::Paid)->amount->toBe(900)->subscription_id->toBe($subscription->id);

    postFakeGatewayEvent(GatewayEventType::SubscriptionEnded, ['subscription' => 'fake_sub_r'])->assertOk();
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Grace);
});

it('refuses an unsigned or wrongly signed event, and answers 404 for an unknown gateway', function (): void {
    postFakeGatewayEvent(GatewayEventType::PaymentFailed, ['reference' => 'TW-NOPE'], signature: 'forged')->assertUnauthorized();

    $this->postJson(route('billing.webhooks.store', 'manual'), ['id' => 'evt', 'type' => 'payment.succeeded'])->assertUnauthorized();
    $this->postJson(route('billing.webhooks.store', 'stripe'), [])->assertNotFound();

    expect(WebhookEvent::query()->count())->toBe(0);
});

it('answers 400 to a signed body that is not an event', function (): void {
    $body = '{"hello":"world"}';

    $this->call('POST', route('billing.webhooks.store', 'fake'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_FAKE_SIGNATURE' => app(FakeGateway::class)->sign($body),
    ], $body)->assertBadRequest();
});

it('acknowledges an event about a payment it does not know, once', function (): void {
    postFakeGatewayEvent(GatewayEventType::PaymentSucceeded, ['reference' => 'TW-UNKNOWN1'], 'evt_unknown')->assertOk();

    expect(WebhookEvent::query()->sole()->processed_at)->not->toBeNull();
});

it('keeps the webhook outside the session and CSRF, and rate limits it', function (): void {
    $route = Route::getRoutes()->getByName('billing.webhooks.store');

    expect($route->gatherMiddleware())->not->toContain('web')->toContain('throttle:billing-webhooks');

    config(['billing.webhooks_per_minute' => 2]);

    $this->postJson(route('billing.webhooks.store', 'manual'))->assertUnauthorized();
    $this->postJson(route('billing.webhooks.store', 'manual'))->assertUnauthorized();
    $this->postJson(route('billing.webhooks.store', 'manual'))->assertTooManyRequests();
});

it('never runs the fake gateway in production', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insidePaymentsWorkspace($workspace, fn (): Payment => Payment::factory()->create(['gateway' => 'fake']));
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(FakeGateway::class))->toThrow(RuntimeException::class);

    $this->postJson(route('billing.webhooks.store', 'fake'), ['id' => 'evt', 'type' => 'payment.succeeded'])->assertNotFound();
    $this->actingAs($workspace->owner)->get(route('billing.fake-checkout.show', $payment))->assertNotFound();
});
