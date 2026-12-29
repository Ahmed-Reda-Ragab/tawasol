<?php

declare(strict_types=1);

namespace App\Modules\Sites\Rules;

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A website address the owner may take (P1-09): well formed, not reserved and not used
 * by any other website, in any workspace. Deleted websites keep their address, so a
 * link to them never starts showing someone else's site.
 */
final class WebsiteSlug implements ValidationRule
{
    public function __construct(private readonly ?Website $website = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SiteAddress::isWellFormed($value)) {
            $fail('publishing.validation.slug_format')->translate();

            return;
        }

        if (SiteAddress::isReserved($value)) {
            $fail('publishing.validation.slug_reserved')->translate();

            return;
        }

        $taken = Website::withoutWorkspaceScope()
            ->withTrashed()
            ->where('slug', $value)
            ->when($this->website !== null, fn ($query) => $query->whereKeyNot($this->website?->getKey()))
            ->exists();

        if ($taken) {
            $fail('publishing.validation.slug_taken')->translate();
        }
    }
}
