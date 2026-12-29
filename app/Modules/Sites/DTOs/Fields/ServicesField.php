<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * Services picked from the owner's catalog (the pricing section's choice and its highlighted
 * plan), shared by every language. The value is a list of service ids, or with $multiple
 * off a single id or null. The editor offers the catalog's active services
 * (<x-sections.service-picker>, through the Catalog contract); with $pricedOnly, only those
 * whose price is shown.
 *
 * Rules check the form of an id only: the section reads the services through the catalog,
 * which leaves out any id that is not an active service of this workspace.
 */
final readonly class ServicesField extends Field
{
    public const int MAX_ITEMS = 12;

    /** @var list<string> */
    private const array ID_RULES = ['string', 'max:26', 'alpha_num:ascii'];

    public function __construct(
        string $key,
        string $label,
        bool $required = false,
        ?string $hint = null,
        public bool $multiple = true,
        public bool $pricedOnly = false,
        public int $maxItems = self::MAX_ITEMS,
    ) {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'services';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        return $this->multiple ? ['array', 'max:'.$this->maxItems] : self::ID_RULES;
    }

    public function rules(): array
    {
        $rules = parent::rules();

        if ($this->multiple) {
            $rules["{$this->key}.*"] = [...self::ID_RULES, 'distinct'];
        }

        return $rules;
    }

    /**
     * A list of distinct ids in their order, or the single id (null when there is none).
     *
     * @return list<string>|string|null
     */
    public function sanitize(mixed $value): array|string|null
    {
        if (! $this->multiple) {
            return self::isId($value) ? $value : null;
        }

        return self::ids($value);
    }

    /**
     * The valid ids of a stored list, once each, in their order.
     *
     * @return list<string>
     */
    public static function ids(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter($value, self::isId(...))));
    }

    /**
     * Whether the value has the form of a service id: 1–26 letters and digits (a ULID).
     *
     * @phpstan-assert-if-true string $value
     */
    public static function isId(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9]{1,26}$/D', $value) === 1;
    }
}
