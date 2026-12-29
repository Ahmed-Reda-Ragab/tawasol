<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\Certification;
use App\Support\Localization\Translations;

/**
 * Creates a certificate at the end of the list, or updates one. Each date is a month
 * and a year, both or neither.
 */
final class SaveCertification
{
    /**
     * @param  array<string, mixed>  $input  validated SaveCertificationRequest data
     */
    public function handle(Certification $certification, array $input): Certification
    {
        foreach ($certification->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $certification->replaceTranslations($field, Translations::filled($values));
        }

        $number = static fn (string $key): ?int => is_numeric($input[$key] ?? null) ? (int) $input[$key] : null;

        $certification->fill([
            'issued_year' => $number('issued_year'),
            'issued_month' => $number('issued_month'),
            'expiry_year' => $number('expiry_year'),
            'expiry_month' => $number('expiry_month'),
            'credential_url' => filled($input['credential_url'] ?? null) ? (string) $input['credential_url'] : null,
        ]);

        if (! $certification->exists) {
            $certification->sort_order = Certification::nextSortOrder();
        }

        $certification->save();

        ProfileUpdated::dispatch($certification->workspace_id);

        return $certification;
    }
}
