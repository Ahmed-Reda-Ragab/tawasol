<?php

declare(strict_types=1);

/*
 * Load test for one public website (S17-07, P4-13): plain PHP with curl_multi, no package.
 *
 *   php docks-plan/ops/load-test.php --host=nour.localhost --port=8177 [--path=/] [--requests=300]
 *       [--concurrency=10] [--forms=0] [--https]
 *
 * It connects to 127.0.0.1:{port} (or --ip) and sends Host: {host}, so no DNS is needed.
 *
 * 1. GET {path} {requests} times, {concurrency} at a time.
 * 2. With --forms=N: reads the first form of the page (its hidden inputs, the token and the
 *    fields), waits the form's minimum time, then POSTs it N times to /forms as the page's
 *    JavaScript does (Accept: application/json). Each POST counts against the website's
 *    form limits (config/sites.php); raise them on the server under test to measure the
 *    accepted path, or keep them to see the 429s.
 *
 * Prints, per phase: requests per second, latency percentiles and the status codes.
 * Run it against a server you run yourself (php artisan serve --port=8177), never against
 * someone else's, and never against production without warning the team.
 */

$options = getopt('', ['host:', 'port:', 'ip:', 'path:', 'requests:', 'concurrency:', 'forms:', 'https']);

$host = (string) ($options['host'] ?? '');

if ($host === '') {
    fwrite(STDERR, "Usage: php docks-plan/ops/load-test.php --host=site.localhost --port=8177 [--requests=300] [--concurrency=10] [--forms=0]\n");
    exit(1);
}

$scheme = isset($options['https']) ? 'https' : 'http';
$port = (int) ($options['port'] ?? ($scheme === 'https' ? 443 : 80));
$ip = (string) ($options['ip'] ?? '127.0.0.1');
$path = (string) ($options['path'] ?? '/');
$requests = max(1, (int) ($options['requests'] ?? 300));
$concurrency = max(1, (int) ($options['concurrency'] ?? 10));
$forms = max(0, (int) ($options['forms'] ?? 0));
$base = $scheme.'://'.$host.':'.$port;

/**
 * Sends the requests made by $make(index), $concurrency at a time.
 *
 * @param  Closure(int): array{method: string, url: string, body?: string, headers?: list<string>}  $make
 * @return array{wall: float, times: list<float>, statuses: array<int, int>, bodies: list<string>}
 */
function loadTestRun(int $total, int $concurrency, Closure $make, string $host, int $port, string $ip, bool $keepBodies = false): array
{
    $multi = curl_multi_init();
    $started = microtime(true);
    $next = 0;
    $active = [];
    $times = [];
    $statuses = [];
    $bodies = [];

    $add = static function () use (&$next, &$active, $total, $make, $multi, $host, $port, $ip): void {
        if ($next >= $total) {
            return;
        }

        $request = $make($next++);
        $handle = curl_init($request['url']);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $request['method'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_RESOLVE => [$host.':'.$port.':'.$ip],
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => $request['headers'] ?? [],
            CURLOPT_ENCODING => '',
        ]);

        if (isset($request['body'])) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $request['body']);
        }

        curl_multi_add_handle($multi, $handle);
        $active[(int) $handle] = $handle;
    };

    for ($index = 0; $index < $concurrency; $index++) {
        $add();
    }

    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.05);

        while (($done = curl_multi_info_read($multi)) !== false) {
            $handle = $done['handle'];
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $times[] = (float) curl_getinfo($handle, CURLINFO_TOTAL_TIME) * 1000;
            $statuses[$status] = ($statuses[$status] ?? 0) + 1;

            if ($keepBodies) {
                $bodies[] = (string) curl_multi_getcontent($handle);
            }

            curl_multi_remove_handle($multi, $handle);
            unset($active[(int) $handle]);
            $add();
        }
    } while ($active !== []);

    curl_multi_close($multi);

    return ['wall' => microtime(true) - $started, 'times' => $times, 'statuses' => $statuses, 'bodies' => $bodies];
}

/**
 * @param  array{wall: float, times: list<float>, statuses: array<int, int>, bodies: list<string>}  $result
 */
function loadTestReport(string $title, array $result, int $concurrency): void
{
    $times = $result['times'];
    sort($times);
    $count = count($times);
    $at = static fn (float $share): float => $times[min($count - 1, (int) floor($share * $count))] ?? 0.0;
    ksort($result['statuses']);

    printf("\n%s\n", $title);
    printf("  requests: %d at concurrency %d in %.2f s = %.1f req/s\n", $count, $concurrency, $result['wall'], $count / max($result['wall'], 0.001));
    printf("  latency ms: p50 %.0f, p90 %.0f, p99 %.0f, max %.0f\n", $at(0.5), $at(0.9), $at(0.99), $times[$count - 1] ?? 0.0);
    printf("  statuses: %s\n", implode(', ', array_map(static fn (int $status, int $times): string => $status.' x'.$times, array_keys($result['statuses']), $result['statuses'])));
}

$page = loadTestRun($requests, $concurrency, static fn (int $index): array => ['method' => 'GET', 'url' => $base.$path], $host, $port, $ip);
loadTestReport('GET '.$base.$path, $page, $concurrency);

if ($forms === 0) {
    exit(0);
}

$sample = loadTestRun(1, 1, static fn (int $index): array => ['method' => 'GET', 'url' => $base.$path], $host, $port, $ip, true);
$document = new DOMDocument;
@$document->loadHTML('<?xml encoding="utf-8"?>'.($sample['bodies'][0] ?? ''));
$xpath = new DOMXPath($document);
$form = $xpath->query('//form[@data-site-form] | //form[contains(@action, "/forms")]')->item(0);

if (! $form instanceof DOMElement) {
    fwrite(STDERR, "No form on {$path}.\n");
    exit(1);
}

$fields = [];

foreach ($xpath->query('.//input | .//textarea | .//select', $form) as $input) {
    if (! $input instanceof DOMElement || $input->getAttribute('name') === '' || $input->getAttribute('tabindex') === '-1') {
        continue;
    }

    $name = $input->getAttribute('name');
    $type = strtolower($input->getAttribute('type'));

    $fields[$name] = match (true) {
        $input->tagName === 'select' => (string) ($xpath->query('.//option[@value != ""]', $input)->item(0)?->getAttribute('value') ?? ''),
        $type === 'hidden' => $input->getAttribute('value'),
        $type === 'email' => 'load.test@example.com',
        $type === 'tel' => '+201001234567',
        $type === 'checkbox', $type === 'radio' => $input->getAttribute('value') !== '' ? $input->getAttribute('value') : '1',
        $input->tagName === 'textarea' => 'A load test message, please ignore it.',
        default => 'Load Test',
    };
}

sleep(4);

$body = http_build_query($fields);
$submitted = loadTestRun($forms, $concurrency, static fn (int $index): array => [
    'method' => 'POST',
    'url' => $base.'/forms',
    'body' => $body,
    'headers' => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest'],
], $host, $port, $ip, true);

loadTestReport('POST '.$base.'/forms ('.count($fields).' fields)', $submitted, $concurrency);
printf("  first answer: %s\n", substr(trim($submitted['bodies'][0] ?? ''), 0, 200));
