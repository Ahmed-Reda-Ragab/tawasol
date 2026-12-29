<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Writes product events to product_events, synchronously (one insert). Scoped like
 * CurrentWorkspace, so a long-running worker never keeps one request's workspace.
 */
final class DatabaseProductEvents implements ProductEvents
{
    private const string NAME_PATTERN = '/\A[a-z][a-z0-9_]{0,59}\z/';

    private const string KEY_PATTERN = '/\A[a-z][a-z0-9_]{0,39}\z/';

    /**
     * Parts of a property key that point to personal data ("visitor_email", "ip_hash").
     *
     * @var list<string>
     */
    private const array PERSONAL_KEY_PARTS = [
        'email', 'mail', 'phone', 'mobile', 'whatsapp', 'name', 'ip', 'address', 'message',
        'details', 'body', 'text', 'answers', 'password', 'token', 'secret', 'agent', 'referrer',
    ];

    /**
     * Longer strings are free text, not keys or ids.
     */
    private const int MAX_VALUE_LENGTH = 64;

    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly AuthFactory $auth,
        private readonly LoggerInterface $log,
    ) {}

    public function record(string $name, array $properties = [], ?string $workspaceId = null, ?int $userId = null): void
    {
        try {
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                $this->log->warning('Product event skipped: the name is not snake_case.', ['event' => Str::limit($name, 60)]);

                return;
            }

            $signedIn = $this->auth->guard()->id();

            ProductEvent::query()->create([
                'workspace_id' => $workspaceId ?? $this->current->get()?->id,
                'user_id' => $userId ?? (is_int($signedIn) ? $signedIn : null),
                'name' => $name,
                'properties' => $this->withoutPersonalData($properties),
                'occurred_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $this->log->warning('Product event not recorded.', [
                'event' => $name,
                'exception' => $exception::class,
                'error' => Str::limit($exception->getMessage(), 300),
            ]);
        }
    }

    public function hasRecorded(array $names): bool
    {
        $workspace = $this->current->get();

        if ($workspace === null || $names === []) {
            return false;
        }

        return ProductEvent::query()->where('workspace_id', $workspace->id)->whereIn('name', $names)->exists();
    }

    /**
     * Keeps flat, snake_case keys with scalar values, and drops anything that may be
     * personal data: keys such as email or name, emails, phone numbers and long text.
     *
     * @param  array<array-key, mixed>  $properties
     * @return array<string, scalar|null>
     */
    private function withoutPersonalData(array $properties): array
    {
        $kept = [];

        foreach ($properties as $key => $value) {
            if (! is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1 || $this->isPersonalKey($key)) {
                continue;
            }

            if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
                $kept[$key] = $value;

                continue;
            }

            if (is_string($value) && ! $this->mayBePersonal($value)) {
                $kept[$key] = $value;
            }
        }

        return $kept;
    }

    private function isPersonalKey(string $key): bool
    {
        return array_intersect(explode('_', $key), self::PERSONAL_KEY_PARTS) !== [];
    }

    /**
     * An email, a phone number or free text.
     */
    private function mayBePersonal(string $value): bool
    {
        return mb_strlen($value) > self::MAX_VALUE_LENGTH
            || str_contains($value, '@')
            || preg_match('/\A\+?[\d\s\-().]{7,}\z/', $value) === 1
            || preg_match('/\s/u', $value) === 1;
    }
}
