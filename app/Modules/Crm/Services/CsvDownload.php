<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Support\Tenancy\CurrentWorkspace;
use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A CSV of the current workspace, streamed row by row: UTF-8 with a byte order mark so
 * Excel shows Arabic, never cached. The rows are read while the response is sent, after the
 * middleware has closed the workspace, so the stream opens it again.
 */
final class CsvDownload
{
    public function __construct(private readonly CurrentWorkspace $current) {}

    /**
     * @param  Closure(): iterable<list<string>>  $rows  cells already safe (CrmCsvExport::cell())
     */
    public function stream(string $name, string $timezone, Closure $rows): StreamedResponse
    {
        $current = $this->current;
        $workspace = $current->require();

        return response()->streamDownload(
            static function () use ($current, $workspace, $rows): void {
                $current->runAs($workspace, static function () use ($rows): void {
                    $output = fopen('php://output', 'wb');

                    if ($output === false) {
                        return;
                    }

                    fwrite($output, "\xEF\xBB\xBF");

                    foreach ($rows() as $row) {
                        fputcsv($output, $row, ',', '"', '');
                    }

                    fclose($output);
                });
            },
            "{$name}-".now()->setTimezone($timezone)->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private'],
        );
    }
}
