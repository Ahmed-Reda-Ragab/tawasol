<?php

declare(strict_types=1);

namespace App\Modules\Directory\Contracts;

use App\Modules\Directory\DTOs\DirectoryChoice;

/**
 * Putting a website of the current workspace in the directory, for the onboarding wizard.
 * Only ever call join() because the owner asked for it.
 */
interface DirectoryEnrollment
{
    /**
     * @return array<string, string> key => name in the current language
     */
    public function categories(): array;

    /**
     * @return array<string, string> key => name in the current language
     */
    public function governorates(): array;

    /**
     * The category that fits a website made from this preset, or null.
     */
    public function suggestedCategory(string $presetKey): ?string;

    public function choiceFor(string $websiteId): ?DirectoryChoice;

    /**
     * Lists the website, or changes how it is listed. Visitors see it while it is live.
     *
     * @return bool false when staff took it out, which its owner cannot undo
     */
    public function join(string $websiteId, DirectoryChoice $choice): bool;
}
