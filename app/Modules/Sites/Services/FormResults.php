<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Forms\FormSchema;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;

/**
 * The outcome of a form sent without JavaScript, carried to the page the visitor is sent
 * back to (P1-11). Public websites keep no session and set no cookie (ADR-004), so the
 * endpoint keeps the outcome in the cache under a random key for a few minutes
 * (sites.forms.result_ttl) and redirects to the page with ?form_result={key}. That page is
 * drawn once, uncached, with the outcome in an in-memory session (session()), which is
 * where <x-sites.form> reads errors, old input and the thank-you flash from.
 */
final class FormResults
{
    /** The query parameter that carries the key. */
    public const string QUERY = 'form_result';

    public function __construct(private readonly PublicSites $sites) {}

    /**
     * @param  array{section: string, errors?: array<string, list<string>>, old?: array<string, mixed>, sent?: bool, whatsapp?: string|null}  $result
     */
    public function keep(string $websiteId, array $result): string
    {
        $key = Str::random(40);

        $this->sites->store()->put($this->cacheKey($key), ['website' => $websiteId, ...$result], (int) config('sites.forms.result_ttl', 600));

        return $key;
    }

    /**
     * The outcome kept under the key for this website, once: a second read finds nothing.
     *
     * @return array{section: string, errors: array<string, list<string>>, old: array<string, mixed>, sent: bool, whatsapp: string|null}|null
     */
    public function pull(mixed $key, string $websiteId): ?array
    {
        if (! is_string($key) || preg_match('/^[A-Za-z0-9]{40}$/D', $key) !== 1) {
            return null;
        }

        $result = $this->sites->store()->pull($this->cacheKey($key));

        if (! is_array($result) || ($result['website'] ?? null) !== $websiteId || ! is_string($result['section'] ?? null)) {
            return null;
        }

        return [
            'section' => $result['section'],
            'errors' => is_array($result['errors'] ?? null) ? $result['errors'] : [],
            'old' => is_array($result['old'] ?? null) ? $result['old'] : [],
            'sent' => ($result['sent'] ?? false) === true,
            'whatsapp' => is_string($result['whatsapp'] ?? null) ? $result['whatsapp'] : null,
        ];
    }

    /**
     * An in-memory session holding the outcome the way a redirect with errors, old input
     * or a flash leaves it: nothing is stored and no cookie is sent.
     *
     * @param  array{section: string, errors: array<string, list<string>>, old: array<string, mixed>, sent: bool, whatsapp: string|null}  $result
     */
    public function session(array $result): Store
    {
        $session = new Store('site_form', new ArraySessionHandler(1));
        $session->start();

        if ($result['sent']) {
            $session->put(FormSchema::FLASH, ['section' => $result['section'], 'whatsapp' => $result['whatsapp']]);

            return $session;
        }

        $session->put('_old_input', [...$result['old'], FormSchema::SECTION_INPUT => $result['section']]);
        $session->put('errors', (new ViewErrorBag)->put('default', new MessageBag($result['errors'])));

        return $session;
    }

    private function cacheKey(string $key): string
    {
        return 'site-form-result:'.$key;
    }
}
