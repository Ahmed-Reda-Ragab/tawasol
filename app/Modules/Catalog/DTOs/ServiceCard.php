<?php

declare(strict_types=1);

namespace App\Modules\Catalog\DTOs;

/**
 * One service in one language, as website sections show it (plan §5.3).
 *
 * $price is the whole price as visitors read it ("From EGP 1,500.00"), or null when the
 * owner hides it. A pricing card shows it in parts: $amount is the formatted amount alone
 * ("EGP 1,500.00"), null for a price on request or a hidden one, and $priceType says how
 * to read it: one of the constants below.
 *
 * $features is what the package includes, $deliveryDays how long it takes, $addons what can be
 * added for a price, and $image its picture (S25); each is empty until the owner fills it in.
 */
final readonly class ServiceCard
{
    public const string FIXED = 'fixed';

    public const string STARTING_AT = 'starting_at';

    public const string HOURLY = 'hourly';

    public const string ON_REQUEST = 'on_request';

    public const string HIDDEN = 'hidden';

    /**
     * @param  list<string>  $features
     * @param  list<ServiceAddonCard>  $addons
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $summary,
        public ?string $description,
        public ?string $price,
        public ?string $amount = null,
        public string $priceType = self::HIDDEN,
        public array $features = [],
        public ?int $deliveryDays = null,
        public array $addons = [],
        public ?ServiceImage $image = null,
    ) {}
}
