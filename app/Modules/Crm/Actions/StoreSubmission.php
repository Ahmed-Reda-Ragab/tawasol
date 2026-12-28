<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Services\TextInput;
use Illuminate\Support\Facades\DB;

/**
 * Stores what a visitor sent, in a transaction of its own, before anything else
 * runs (plan §6.2, Principle 9). Spam is complete once stored; any other
 * submission waits, unprocessed, for its contact and lead.
 *
 * Only what the CRM may keep is stored: whitelisted UTM parameters, the referrer
 * without its query string, a hash of the IP and a shortened user agent.
 */
final class StoreSubmission
{
    private const int MAX_ANSWER_LENGTH = 10000;

    public function handle(IntakeSubmission $input): FormSubmission
    {
        $verdict = SpamVerdict::from($input->spamVerdict);

        return DB::transaction(fn (): FormSubmission => FormSubmission::query()->create([
            'website_id' => $input->websiteId,
            'page_id' => $input->pageId,
            'section_id' => $input->sectionId,
            'form_type' => $input->formType,
            'locale' => TextInput::clip($input->locale, 5) ?? '',
            'answers' => $this->answers($input->answers),
            'service_id' => $input->serviceId,
            ...$this->utm($input->utm),
            'referrer' => $this->referrer($input->referrer),
            'ip_hash' => $this->ipHash($input->ipHash),
            'user_agent' => TextInput::clip($input->userAgent, 255),
            'spam_verdict' => $verdict,
            'processed_at' => $verdict === SpamVerdict::Spam ? now() : null,
        ]));
    }

    /**
     * Each answer with exactly its key, label, value and type.
     *
     * @param  array<array-key, mixed>  $answers
     * @return list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}>
     */
    private function answers(array $answers): array
    {
        $kept = [];

        foreach ($answers as $answer) {
            if (! is_array($answer)) {
                continue;
            }

            $kept[] = [
                'key' => TextInput::clip($answer['key'] ?? null, 100) ?? '',
                'label' => TextInput::clip($answer['label'] ?? null, 255) ?? '',
                'value' => $this->answerValue($answer['value'] ?? null),
                'type' => TextInput::clip($answer['type'] ?? null, 30) ?? 'text',
            ];
        }

        return $kept;
    }

    /**
     * @return string|int|float|bool|list<string>|null
     */
    private function answerValue(mixed $value): string|int|float|bool|array|null
    {
        return match (true) {
            is_bool($value), is_int($value), is_float($value) => $value,
            is_string($value) => TextInput::clip($value, self::MAX_ANSWER_LENGTH),
            is_array($value) => array_values(array_filter(
                array_map(static fn (mixed $item): ?string => TextInput::clip($item, 255), $value),
                static fn (?string $item): bool => $item !== null,
            )),
            default => null,
        };
    }

    /**
     * The whitelisted UTM parameters, one column each; every other key is dropped.
     *
     * @param  array<array-key, mixed>  $utm
     * @return array<string, string|null>
     */
    private function utm(array $utm): array
    {
        $kept = [];

        foreach (FormSubmission::UTM_KEYS as $key) {
            $kept[$key] = TextInput::clip($utm[$key] ?? null, 255);
        }

        return $kept;
    }

    /**
     * The referring page's origin and path. Its query string and fragment can
     * carry personal data or tokens, so they are dropped, and so is anything
     * that is not an http(s) URL.
     */
    private function referrer(?string $referrer): ?string
    {
        $parts = parse_url((string) TextInput::clip($referrer, 2048));

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || ! isset($parts['host'])) {
            return null;
        }

        $origin = strtolower($parts['scheme'].'://'.$parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');

        return TextInput::clip($origin.($parts['path'] ?? ''), 1000);
    }

    /**
     * The visitor's IP hash. A value that is not a SHA-256 hex digest may be a raw
     * IP passed by mistake, so it is hashed with the app key before it is stored.
     */
    private function ipHash(?string $ipHash): ?string
    {
        $ipHash = TextInput::clip($ipHash, 2048);

        if ($ipHash === null) {
            return null;
        }

        return preg_match('/\A[0-9a-f]{64}\z/i', $ipHash) === 1
            ? strtolower($ipHash)
            : hash_hmac('sha256', $ipHash, (string) config('app.key'));
    }
}
