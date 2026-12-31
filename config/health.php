<?php

declare(strict_types=1);

/*
 * GET /health (P4-13, App\Http\Controllers\HealthController): what an uptime monitor checks
 * beyond Laravel's /up. It answers JSON, 200 when every check passes and 503 otherwise.
 * See docks-plan/ops/runbook.md.
 *
 * - token: required, sent as "Authorization: Bearer <token>" or ?token=<token>. Empty turns
 *   the endpoint off (404). Use a long random value: php -r "echo bin2hex(random_bytes(24));"
 * - queues: the queues of the default connection whose backlog is checked (the media
 *   conversions run on their own queue, media-library.queue_name).
 * - queue_max_age: seconds the oldest waiting job may wait before the check fails; a
 *   backlog that old means no worker is running or they cannot keep up.
 * - failed_jobs_max: how many jobs may fail for good within an hour before the check fails.
 * - disk_path, disk_min_free_mb: the check fails when the disk holding disk_path has less
 *   free space than this (uploads, backups and logs live in storage/).
 */

return [

    'token' => env('HEALTH_TOKEN', ''),

    'queues' => array_values(array_filter(array_map('trim', explode(',', (string) env('HEALTH_QUEUES', 'default,media'))))),

    'queue_max_age' => (int) env('HEALTH_QUEUE_MAX_AGE', 600),

    'failed_jobs_max' => (int) env('HEALTH_FAILED_JOBS_MAX', 0),

    'disk_path' => env('HEALTH_DISK_PATH', storage_path()),

    'disk_min_free_mb' => (int) env('HEALTH_DISK_MIN_FREE_MB', 1024),

];
