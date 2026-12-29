<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\GatewayEventType;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * A pretend card gateway for local work and tests (S16-04). It refuses to exist in production.
 * The checkout sends the owner to the app's own fake page (billing.fake-checkout.show), whose
 * Pay and Fail buttons post signed webhook events to /billing/webhooks/fake, as a real gateway
 * would. Recurring: tests drive renewals with subscription.* events.
 *
 * An event is a JSON body signed with HMAC-SHA256 and config billing.gateways.fake.secret in
 * the X-Fake-Signature header (sign(), event()).
 */
final class FakeGateway implements PaymentGateway
{
    public const string KEY = 'fake';

    public const string SIGNATURE_HEADER = 'X-Fake-Signature';

    public function __construct(
        private readonly Repository $config,
        Application $app,
    ) {
        if ($app->isProduction()) {
            throw new RuntimeException('The fake payment gateway cannot run in production.');
        }
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function billingMode(): BillingMode
    {
        return BillingMode::Recurring;
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        return new CheckoutSession(redirectUrl: route('billing.fake-checkout.show', $request->paymentId));
    }

    public function verifyWebhook(Request $request): bool
    {
        $signature = $request->header(self::SIGNATURE_HEADER);

        return is_string($signature) && hash_equals($this->sign($request->getContent()), $signature);
    }

    public function parseEvent(Request $request): GatewayEvent
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['id'] ?? null) || ! is_string($payload['type'] ?? null)) {
            throw new InvalidArgumentException('A fake gateway event needs an id and a type.');
        }

        $type = GatewayEventType::tryFrom($payload['type']) ?? throw new InvalidArgumentException("Unknown fake gateway event [{$payload['type']}].");

        return new GatewayEvent(
            id: $payload['id'],
            type: $type,
            payload: $payload,
            paymentReference: is_string($payload['reference'] ?? null) ? $payload['reference'] : null,
            subscriptionRef: is_string($payload['subscription'] ?? null) ? $payload['subscription'] : null,
            gatewayRef: is_string($payload['charge'] ?? null) ? $payload['charge'] : null,
            amount: is_int($payload['amount'] ?? null) ? $payload['amount'] : null,
            currency: is_string($payload['currency'] ?? null) ? $payload['currency'] : null,
        );
    }

    public function cancel(Subscription $subscription): void {}

    public function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) $this->config->get('billing.gateways.fake.secret'));
    }

    /**
     * A signed event as the fake gateway would post it.
     *
     * @param  array<string, mixed>  $fields  reference, subscription, charge, amount, currency
     * @return array{body: string, signature: string}
     */
    public function event(GatewayEventType $type, array $fields = [], ?string $id = null): array
    {
        $body = (string) json_encode(['id' => $id ?? 'evt_'.Str::lower(Str::random(16)), 'type' => $type->value, ...$fields], JSON_THROW_ON_ERROR);

        return ['body' => $body, 'signature' => $this->sign($body)];
    }
}
