<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Enums\Locale;
use App\Modules\Content\DTOs\ContentPage;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use Illuminate\Contracts\Config\Repository;

/**
 * Tawasol's legal pages (P4-11): drafts for a lawyer's review, in Markdown under
 * resources/content/legal/{ar,en}. The company details, contact, law and sub-processors come
 * from config/legal.php, and the retention periods from the code that applies them, so the
 * texts never drift from what the product does.
 */
final class LegalPages
{
    /**
     * The legal pages, in the order footers list them.
     */
    public const array DOCUMENTS = ['terms', 'privacy', 'acceptable-use', 'data-processing'];

    /**
     * How long a workspace export's download link works: Workspace\Services\WorkspaceExports::LINK_HOURS,
     * which is private to its module (a test keeps the two equal).
     */
    public const int EXPORT_LINK_HOURS = 72;

    public function __construct(
        private readonly MarkdownPages $pages,
        private readonly Repository $config,
    ) {}

    public function find(string $document, Locale $locale): ?ContentPage
    {
        if (! in_array($document, self::DOCUMENTS, true)) {
            return null;
        }

        return $this->pages->find('legal', $document, $locale, $this->tokens($locale));
    }

    /**
     * Whether a lawyer reviewed the texts (config legal.reviewed); until then each page says it is a draft.
     */
    public function reviewed(): bool
    {
        return (bool) $this->config->get('legal.reviewed', false);
    }

    /**
     * The version of the terms a new account accepts.
     */
    public function version(): string
    {
        return (string) $this->config->get('legal.version', 'draft');
    }

    /**
     * @return array<string, string>
     */
    private function tokens(Locale $locale): array
    {
        return [
            'company_name' => $this->localized('legal.company.name', $locale),
            'company_address' => $this->localized('legal.company.address', $locale),
            'contact_email' => $this->localized('legal.contact_email', $locale),
            'governing_law' => $this->localized('legal.governing_law', $locale),
            'courts' => $this->localized('legal.courts', $locale),
            'effective_date' => $this->localized('legal.effective_date', $locale),
            'version' => $this->version(),
            'app_url' => (string) $this->config->get('app.url'),
            'sites_domain' => $this->config->get('sites.address') === 'subdomain' ? (string) $this->config->get('sites.domain') : (string) parse_url((string) $this->config->get('app.url'), PHP_URL_HOST),
            'workspace_grace_days' => (string) WorkspaceDeletions::GRACE_DAYS,
            'export_link_hours' => (string) self::EXPORT_LINK_HOURS,
            'spam_retention_days' => (string) (int) $this->config->get('crm.spam.purge_after_days', 30),
            'backup_retention_days' => (string) (int) $this->config->get('backup.keep_days', 30),
            'abuse_report_retention_months' => (string) (int) $this->config->get('platform.abuse_reports.keep_personal_data_months', 6),
            'subprocessors' => $this->subprocessors($locale),
        ];
    }

    /**
     * The sub-processors as a Markdown list: name, purpose (location).
     */
    private function subprocessors(Locale $locale): string
    {
        $lines = [];

        foreach ((array) $this->config->get('legal.subprocessors', []) as $processor) {
            if (! is_array($processor) || ! is_string($processor['name'] ?? null)) {
                continue;
            }

            $purpose = $this->pick($processor['purpose'] ?? '', $locale);
            $location = $this->pick($processor['location'] ?? '', $locale);
            $lines[] = '- **'.$processor['name'].'**'.($purpose !== '' ? ' — '.$purpose : '').($location !== '' ? ' ('.$location.')' : '');
        }

        return implode("\n", $lines);
    }

    private function localized(string $key, Locale $locale): string
    {
        return $this->pick($this->config->get($key, ''), $locale);
    }

    /**
     * A config value that is one string, or one string per language.
     */
    private function pick(mixed $value, Locale $locale): string
    {
        if (is_array($value)) {
            $value = $value[$locale->value] ?? reset($value);
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
