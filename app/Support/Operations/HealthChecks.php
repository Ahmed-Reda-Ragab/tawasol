<?php

declare(strict_types=1);

namespace App\Support\Operations;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use Throwable;

/**
 * The checks behind GET /health (P4-13): the database answers, the cache keeps a value, no
 * queued job has waited longer than health.queue_max_age, few enough jobs failed for good in
 * the last hour (health.failed_jobs_max), and the disk has room. A check that throws fails without its message, so nothing internal leaks to the monitor.
 */
final class HealthChecks
{
    public function __construct(
        private readonly DatabaseManager $database,
        private readonly CacheFactory $cache,
        private readonly QueueFactory $queues,
        private readonly Config $config,
    ) {}

    /**
     * @return array{healthy: bool, checks: array{database: array{ok: bool, ms?: float}, cache: array{ok: bool}, queue: array{ok: bool, pending?: int, oldest_seconds?: int}, failed_jobs: array{ok: bool, last_hour?: int}, disk: array{ok: bool, free_mb?: int}}}
     */
    public function run(): array
    {
        $checks = [
            'database' => $this->database(),
            'cache' => $this->cache(),
            'queue' => $this->queue(),
            'failed_jobs' => $this->failedJobs(),
            'disk' => $this->disk(),
        ];

        return [
            'healthy' => array_filter($checks, static fn (array $check): bool => $check['ok'] === false) === [],
            'checks' => $checks,
        ];
    }

    /**
     * @return array{ok: bool, ms?: float}
     */
    private function database(): array
    {
        try {
            $started = hrtime(true);
            $this->database->connection()->select('select 1');

            return ['ok' => true, 'ms' => round((hrtime(true) - $started) / 1_000_000, 1)];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * @return array{ok: bool}
     */
    private function cache(): array
    {
        try {
            $store = $this->cache->store();
            $key = 'health:'.Str::random(12);
            $value = Str::random(16);
            $store->put($key, $value, 10);
            $kept = $store->get($key) === $value;
            $store->forget($key);

            return ['ok' => $kept];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * @return array{ok: bool, pending?: int, oldest_seconds?: int}
     */
    private function queue(): array
    {
        try {
            $connection = $this->queues->connection();
            $now = CarbonImmutable::now()->getTimestamp();
            $pending = 0;
            $oldest = 0;

            /** @var list<string> $names */
            $names = (array) $this->config->get('health.queues', ['default']);

            foreach ($names as $name) {
                $pending += $connection->pendingSize($name);
                $createdAt = $connection->creationTimeOfOldestPendingJob($name);

                if ($createdAt !== null) {
                    $oldest = max($oldest, $now - (int) $createdAt);
                }
            }

            return [
                'ok' => $oldest <= (int) $this->config->get('health.queue_max_age', 600),
                'pending' => $pending,
                'oldest_seconds' => $oldest,
            ];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * Jobs that ran out of tries in the last hour. An hour after the last one the check passes
     * again; the jobs themselves stay in queue:failed.
     *
     * @return array{ok: bool, last_hour?: int}
     */
    private function failedJobs(): array
    {
        try {
            $failed = $this->database
                ->connection($this->config->get('queue.failed.database'))
                ->table((string) $this->config->get('queue.failed.table', 'failed_jobs'))
                ->where('failed_at', '>=', CarbonImmutable::now()->subHour())
                ->count();

            return ['ok' => $failed <= (int) $this->config->get('health.failed_jobs_max', 0), 'last_hour' => $failed];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }

    /**
     * @return array{ok: bool, free_mb?: int}
     */
    private function disk(): array
    {
        $free = @disk_free_space((string) $this->config->get('health.disk_path', storage_path()));

        if ($free === false) {
            return ['ok' => false];
        }

        $freeMegabytes = (int) floor($free / 1_048_576);

        return [
            'ok' => $freeMegabytes >= (int) $this->config->get('health.disk_min_free_mb', 1024),
            'free_mb' => $freeMegabytes,
        ];
    }
}
