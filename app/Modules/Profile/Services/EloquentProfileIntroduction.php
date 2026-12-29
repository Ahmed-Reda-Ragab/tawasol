<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Models\User;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Contracts\ProfileIntroduction;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Support\Localization\Translations;

final class EloquentProfileIntroduction implements ProfileIntroduction
{
    public function __construct(private readonly OpenProfile $open) {}

    public function introduce(User $owner, array $names, array $headlines): void
    {
        $profile = $this->open->handle($owner);

        $profile->replaceTranslations('name', Translations::filled([...$profile->getTranslations('name'), ...$names]));
        $profile->replaceTranslations('headline', Translations::filled([...$profile->getTranslations('headline'), ...$headlines]));
        $profile->save();

        ProfileUpdated::dispatch($profile->workspace_id);
    }
}
