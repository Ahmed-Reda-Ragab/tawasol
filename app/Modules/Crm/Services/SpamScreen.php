<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\SpamBlock;

/**
 * The CRM's own spam checks on a website submission (P3-08), on top of the endpoint's
 * honeypot and fill time. A submission is held as spam, with the reason, when its email
 * or its IP hash is on the workspace's block list, or when its text holds more links
 * than crm.spam.max_links. Otherwise the endpoint's verdict stands. Runs in the
 * submission's workspace.
 */
final class SpamScreen
{
    private const string LINK_PATTERN = '~\b(?:https?://|www\.)\S+~iu';

    /**
     * @return array{0: SpamVerdict, 1: SpamReason|null}
     */
    public function verdict(IntakeSubmission $input, ?string $ipHash): array
    {
        $verdict = SpamVerdict::from($input->spamVerdict);

        if ($verdict === SpamVerdict::Spam) {
            return [$verdict, SpamReason::tryFrom((string) $input->spamReason)];
        }

        if (SpamBlock::blocks(SpamBlockType::Email, SpamBlock::normalizeEmail(TextInput::clip($input->email, 255)))) {
            return [SpamVerdict::Spam, SpamReason::BlockedEmail];
        }

        if (SpamBlock::blocks(SpamBlockType::Ip, $ipHash)) {
            return [SpamVerdict::Spam, SpamReason::BlockedIp];
        }

        if ($this->linkCount($input) > (int) config('crm.spam.max_links', 2)) {
            return [SpamVerdict::Spam, SpamReason::Links];
        }

        return [$verdict, null];
    }

    /**
     * Links in the message and in every text answer.
     */
    private function linkCount(IntakeSubmission $input): int
    {
        $texts = [(string) $input->message];

        foreach ($input->answers as $answer) {
            if (is_array($answer) && is_string($answer['value'] ?? null) && ($answer['key'] ?? null) !== 'message') {
                $texts[] = $answer['value'];
            }
        }

        return (int) preg_match_all(self::LINK_PATTERN, implode("\n", $texts));
    }
}
