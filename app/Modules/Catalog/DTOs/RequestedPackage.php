<?php

declare(strict_types=1);

namespace App\Modules\Catalog\DTOs;

use App\Support\Localization\LocalizedFormatter;

/**
 * A service as someone asked for it, kept with their request (S25): its name, price and the
 * add-ons they chose, on that day. Later changes to the service never reach it.
 */
final readonly class RequestedPackage
{
    /**
     * @param  string  $priceType  one of ServiceCard's price types
     * @param  int|null  $amount  minor units, null for a price type without one
     * @param  list<array{name: string, amount: int}>  $addons
     */
    public function __construct(
        public string $name,
        public string $priceType,
        public ?int $amount,
        public string $currency,
        public array $addons = [],
    ) {}

    /**
     * The price as the owner reads it, or null when the service had none to show.
     */
    public function price(LocalizedFormatter $format): ?string
    {
        $language = $format->locale()->value;
        $amount = $this->amount !== null ? $format->money($this->amount, $this->currency) : null;

        return match (true) {
            $this->priceType === ServiceCard::ON_REQUEST => __('services.price.on_request', [], $language),
            $amount === null => null,
            $this->priceType === ServiceCard::STARTING_AT => __('services.price.starting_at', ['amount' => $amount], $language),
            $this->priceType === ServiceCard::HOURLY => __('services.price.hourly', ['amount' => $amount], $language),
            default => $amount,
        };
    }

    /**
     * The service with its add-ons, or null when they do not add up to one price (no
     * add-on, an hourly price, a price on request).
     */
    public function total(LocalizedFormatter $format): ?string
    {
        if ($this->addons === [] || $this->amount === null || ! in_array($this->priceType, [ServiceCard::FIXED, ServiceCard::STARTING_AT], true)) {
            return null;
        }

        $total = $format->money($this->amount + array_sum(array_column($this->addons, 'amount')), $this->currency);

        return $this->priceType === ServiceCard::STARTING_AT ? __('services.price.starting_at', ['amount' => $total], $format->locale()->value) : $total;
    }

    /**
     * @return array{name: string, price_type: string, amount: int|null, currency: string, addons: list<array{name: string, amount: int}>}
     */
    public function toArray(): array
    {
        return ['name' => $this->name, 'price_type' => $this->priceType, 'amount' => $this->amount, 'currency' => $this->currency, 'addons' => $this->addons];
    }

    /**
     * @param  array<string, mixed>|null  $data  the output of toArray()
     */
    public static function fromArray(?array $data): ?self
    {
        if (! is_string($data['name'] ?? null) || ! is_string($data['price_type'] ?? null) || ! is_string($data['currency'] ?? null)) {
            return null;
        }

        $addons = [];

        foreach (is_array($data['addons'] ?? null) ? $data['addons'] : [] as $addon) {
            if (is_array($addon) && is_string($addon['name'] ?? null) && is_int($addon['amount'] ?? null)) {
                $addons[] = ['name' => $addon['name'], 'amount' => $addon['amount']];
            }
        }

        return new self($data['name'], $data['price_type'], is_int($data['amount'] ?? null) ? $data['amount'] : null, $data['currency'], $addons);
    }
}
