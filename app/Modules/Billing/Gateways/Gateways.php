<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use RuntimeException;

/**
 * The payment gateways by key, and the one checkouts use (config billing.gateway).
 * A real gateway is one more entry in DRIVERS.
 */
final class Gateways
{
    /**
     * @var array<string, class-string<PaymentGateway>>
     */
    public const array DRIVERS = [
        ManualGateway::KEY => ManualGateway::class,
        FakeGateway::KEY => FakeGateway::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Repository $config,
    ) {}

    public function checkout(): PaymentGateway
    {
        return $this->get((string) $this->config->get('billing.gateway', ManualGateway::KEY));
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, self::DRIVERS);
    }

    /**
     * @throws InvalidArgumentException for an unknown gateway
     * @throws RuntimeException when the driver refuses to run here (the fake gateway in production)
     */
    public function get(string $key): PaymentGateway
    {
        if (! $this->has($key)) {
            throw new InvalidArgumentException("Unknown payment gateway [{$key}].");
        }

        return $this->container->make(self::DRIVERS[$key]);
    }
}
