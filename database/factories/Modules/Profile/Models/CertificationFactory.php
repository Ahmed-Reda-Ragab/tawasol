<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Certification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual certificate issued in May 2022 that does not expire, with a credential
 * link. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Certification>
 */
class CertificationFactory extends Factory
{
    /** @var class-string<Certification> */
    protected $model = Certification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'شهادة تصميم تجربة المستخدم', 'en' => 'UX Design Certificate'],
            'issuer' => ['ar' => 'جوجل', 'en' => 'Google'],
            'issued_year' => 2022,
            'issued_month' => 5,
            'expiry_year' => null,
            'expiry_month' => null,
            'credential_url' => 'https://example.com/credential/123',
            'sort_order' => 0,
        ];
    }

    /**
     * Expiring in the given month.
     */
    public function expiring(int $year = 2027, int $month = 5): static
    {
        return $this->state(['expiry_year' => $year, 'expiry_month' => $month]);
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['name', 'issuer'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
