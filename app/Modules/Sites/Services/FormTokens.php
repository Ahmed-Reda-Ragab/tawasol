<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\FormTokenCheck;
use Illuminate\Support\Facades\Date;

/**
 * The signed token every public form carries (P1-11, plan §6.2): "{issued at}.{signature}",
 * where the signature is an HMAC-SHA256, keyed with the app key, of the website id, the
 * section id and the time the page was served. It proves the form came from this website's
 * page, and how long the visitor took to send it.
 *
 * Published pages are cached, so <x-sites.form> prints placeholder() and the controller
 * stamps a fresh token into every response (stamp()). A page served again after a failed
 * submit is stamped with tokens dated min_seconds back, so the visitor can send at once.
 */
final class FormTokens
{
    private const string PLACEHOLDER = 'form-token:pending:';

    /**
     * The value <x-sites.form> prints in its token input until the page is stamped.
     */
    public static function placeholder(string $sectionId): string
    {
        return self::PLACEHOLDER.$sectionId;
    }

    public function issue(string $websiteId, string $sectionId, ?int $issuedAt = null): string
    {
        $issuedAt ??= Date::now()->getTimestamp();

        return $issuedAt.'.'.$this->signature($websiteId, $sectionId, $issuedAt);
    }

    /**
     * A token the visitor can send at once: dated min_seconds back.
     */
    public function issueReady(string $websiteId, string $sectionId): string
    {
        return $this->issue($websiteId, $sectionId, Date::now()->getTimestamp() - $this->minimumSeconds());
    }

    public function check(mixed $token, string $websiteId, string $sectionId): FormTokenCheck
    {
        if (! is_string($token) || preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/D', $token, $parts) !== 1) {
            return FormTokenCheck::Invalid;
        }

        $issuedAt = (int) $parts[1];

        if (! hash_equals($this->signature($websiteId, $sectionId, $issuedAt), $parts[2])) {
            return FormTokenCheck::Invalid;
        }

        $age = Date::now()->getTimestamp() - $issuedAt;

        return match (true) {
            $age < $this->minimumSeconds() => FormTokenCheck::TooFast,
            $age > (int) config('sites.forms.token.max_age', 86400) => FormTokenCheck::Expired,
            default => FormTokenCheck::Valid,
        };
    }

    /**
     * The page with a token for each form in place of its placeholder.
     *
     * @param  bool  $ready  date the tokens min_seconds back (issueReady)
     */
    public function stamp(string $html, string $websiteId, bool $ready = false): string
    {
        $input = '<input type="hidden" name="'.FormSchema::TOKEN_INPUT.'" value="';

        return (string) preg_replace_callback(
            '/'.preg_quote($input.self::PLACEHOLDER, '/').'([0-9A-Za-z]{1,64})">/',
            fn (array $matches): string => $input.($ready ? $this->issueReady($websiteId, $matches[1]) : $this->issue($websiteId, $matches[1])).'">',
            $html,
        );
    }

    private function signature(string $websiteId, string $sectionId, int $issuedAt): string
    {
        return hash_hmac('sha256', "site-form|{$websiteId}|{$sectionId}|{$issuedAt}", (string) config('app.key'));
    }

    private function minimumSeconds(): int
    {
        return (int) config('sites.forms.token.min_seconds', 3);
    }
}
