<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Enums\Locale;
use App\Modules\Notifications\DTOs\WeeklySummary;
use App\Modules\Notifications\Services\WeeklySummaries;

/**
 * The weekly summary in Telegram: the workspace, its figures, one tip and a link to the dashboard.
 */
final readonly class WeeklySummaryMessage
{
    public function __construct(
        private WeeklySummary $summary,
        private string $workspaceName,
        private Locale $locale,
    ) {}

    public function html(): string
    {
        $lines = [TelegramHtml::bold(TelegramHtml::escape($this->line('heading'))), TelegramHtml::text($this->workspaceName, 100)];

        foreach (app(WeeklySummaries::class)->rows($this->summary, $this->locale) as $row) {
            $lines[] = TelegramHtml::escape($row['label'].': '.$row['value']);
        }

        return implode("\n", [
            ...$lines,
            '',
            TelegramHtml::escape($this->line('tips.'.$this->summary->tip)),
            '',
            TelegramHtml::link(route('dashboard'), TelegramHtml::escape($this->line('open'))),
        ]);
    }

    private function line(string $key): string
    {
        return __('notifications.weekly_summary.'.$key, [], $this->locale->value);
    }
}
