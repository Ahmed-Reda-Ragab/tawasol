<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Enums\Locale;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Exceptions\StorageLimitReached;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;

/**
 * Stores the profile's CV in one language (P2-18), replacing the one before. The file was
 * checked to be a PDF by UploadProfileCvRequest; the plan's storage is checked here, with
 * the space of the CV it replaces given back, so no route can skip it.
 */
final class SaveProfileCv
{
    private const int BYTES_PER_MB = 1024 * 1024;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @throws StorageLimitReached
     */
    public function handle(ProfessionalProfile $profile, Locale $locale, UploadedFile $file): void
    {
        $remaining = $this->entitlements->for($this->current->require())->remaining('storage.mb');
        $freed = (int) $profile->cv($locale)?->size;

        if ($remaining !== null && (int) $file->getSize() > $remaining * self::BYTES_PER_MB + $freed) {
            throw StorageLimitReached::create();
        }

        $profile->addMedia($file)->toMediaCollection(ProfessionalProfile::cvCollection($locale));

        ProfileUpdated::dispatch($profile->workspace_id);
    }
}
