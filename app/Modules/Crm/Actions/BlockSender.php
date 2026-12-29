<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Models\SpamBlock;

/**
 * Adds an email or an IP hash to the workspace's block list (P3-08): its next
 * submissions are held in the spam folder. Blocking the same one again changes nothing.
 */
final class BlockSender
{
    /**
     * @param  string  $value  an email, or an IP hash as the intake stores it
     */
    public function handle(SpamBlockType $type, string $value, User $member): SpamBlock
    {
        $value = $type === SpamBlockType::Email ? (string) SpamBlock::normalizeEmail($value) : strtolower(trim($value));

        return SpamBlock::query()->firstOrCreate(
            ['type' => $type, 'value' => $value],
            ['created_by' => $member->getKey()],
        );
    }
}
